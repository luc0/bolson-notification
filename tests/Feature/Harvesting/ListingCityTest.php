<?php

use App\Domains\Harvesting\Services\HouseImporter;
use App\Domains\Harvesting\Services\LandImporter;
use App\Domains\Harvesting\Services\RentalImporter;
use App\Domains\Houses\Models\House;
use App\Domains\Lands\Models\Land;
use App\Domains\Locations\Enums\City;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Sources\Data\Source;
use App\Domains\Sources\Enums\SourceType;

/*
| Where a listing is (ADR-009): its own texts first, then a source filtered by city (default_city), then the AI.
| default_city is a fact only because the listing URL is filtered by city: a source without that filter has none.
*/

function cityFilteredSource(?string $defaultCity): Source
{
    return new Source('example', 'Example', SourceType::Agency, 'https://example.com/listado?location_id=62', 'https://example.com/', defaultCity: $defaultCity);
}

function cityItem(string $link, array $overrides = []): array
{
    return ['Content' => 'Lote', 'Link' => $link, 'Caracteristicas' => '', 'Price' => 'U$S 30.000', 'Location' => null, 'City' => null, ...$overrides];
}

it('places a listing that names no city in the city its source listing is filtered by', function () {
    app(LandImporter::class)->import([cityItem('https://example.com/p/1', ['Location' => 'Barrio sin nombre conocido'])], cityFilteredSource('el_bolson'));

    expect(Land::sole()->city)->toBe(City::ElBolson);
});

it('lets the listing\'s own city beat the city its source is filtered by', function () {
    app(LandImporter::class)->import([cityItem('https://example.com/p/1', ['Location' => 'Lago Puelo'])], cityFilteredSource('el_bolson'));

    expect(Land::sole()->city)->toBe(City::LagoPuelo);
});

it('trusts the source city filter over the AI, even when the AI says it is somewhere else', function () {
    app(HouseImporter::class)->import([cityItem('https://example.com/p/1', ['City' => 'other'])], cityFilteredSource('el_hoyo'));

    expect(House::sole()->city)->toBe(City::ElHoyo);
});

it('never assumes a city for a source whose listing is not filtered by city', function () {
    app(LandImporter::class)->import([cityItem('https://example.com/p/1', ['Location' => 'Centro'])], cityFilteredSource(null));

    expect(Land::sole()->city)->toBeNull()
        ->and(Land::listed()->count())->toBe(0);
});

it('takes the city the AI deduced when the texts only name a neighborhood we do not know', function () {
    app(RentalImporter::class)->import([cityItem('https://example.com/p/1', ['Location' => 'Barrio Las Margaritas', 'City' => 'bariloche'])], cityFilteredSource(null));

    expect(Rental::sole()->city)->toBe(City::Bariloche);
});

it('does not store a listing from a place we do not cover', function () {
    $result = app(LandImporter::class)->import([
        cityItem('https://example.com/p/1', ['Location' => 'San Martin De Los Andes, Lacar', 'City' => 'other']),
        cityItem('https://example.com/p/2', ['Location' => 'Melipal', 'City' => 'bariloche']),
    ], cityFilteredSource(null));

    expect(Land::pluck('source')->all())->toBe(['https://example.com/p/2'])
        ->and($result->newItems)->toHaveCount(1);
});

it('keeps a listing the AI places elsewhere when its texts name one of our cities', function () {
    app(LandImporter::class)->import([cityItem('https://example.com/p/1', ['Location' => 'Mallín Ahogado', 'City' => 'other'])], cityFilteredSource(null));

    expect(Land::sole()->city)->toBe(City::ElBolson);
});

it('deactivates a stored listing once the AI places it out of our area', function () {
    $importer = app(LandImporter::class);
    $importer->import([cityItem('https://example.com/p/1', ['Location' => 'El Bolsón']), cityItem('https://example.com/p/2', ['City' => 'el_bolson'])], cityFilteredSource(null));

    $importer->import([cityItem('https://example.com/p/1', ['Location' => 'El Bolsón']), cityItem('https://example.com/p/2', ['City' => 'other'])], cityFilteredSource(null));

    expect(Land::where('source', 'https://example.com/p/2')->sole()->active)->toBeFalse();
});

it('only uses default_city in sources whose listing url is filtered by city', function () {
    $sitesWithDefaultCity = collect(['rental_sites', 'land_sites', 'house_sites'])
        ->flatMap(fn (string $group) => collect(config("sources.{$group}"))->filter(fn (array $site) => ! empty($site['default_city'])));

    // Not proof of a filter, but a list with no query string nor path filter is the whole site: a default would be a guess.
    $sitesWithDefaultCity->each(function (array $site, string $key) {
        $url = parse_url($site['listing_url']);
        $hasFilter = ! empty($url['query']) || substr_count(trim($url['path'] ?? '', '/'), '/') >= 1;

        expect(City::tryFrom($site['default_city']))->not->toBeNull("{$key}: default_city must be a City value")
            ->and($hasFilter)->toBeTrue("{$key}: default_city needs a listing_url filtered by city");
    });
});
