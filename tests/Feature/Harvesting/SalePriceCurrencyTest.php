<?php

use App\Domains\Currencies\Models\ExchangeRate;
use App\Domains\Harvesting\Services\HouseImporter;
use App\Domains\Harvesting\Services\LandImporter;
use App\Domains\Harvesting\Services\RentalImporter;
use App\Domains\Houses\Models\House;
use App\Domains\Lands\Models\Land;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Sources\Data\Source;
use App\Domains\Sources\Enums\SourceType;

/*
| Agencies that publish sale prices in dollars with a bare "$" (Garcia Susini: "$275.000" for a house).
| Below harvesting.min_sale_price_usd in pesos nothing sells, so that amount is dollars.
*/

function saleSource(): Source
{
    return new Source('example', 'Example', SourceType::Agency, 'https://example.com/venta', 'https://example.com/');
}

function saleItem(string $price, string $currency = 'ARS'): array
{
    return ['Content' => 'Casa', 'Link' => 'https://example.com/p/1', 'Caracteristicas' => '', 'Price' => $price, 'Currency' => $currency, 'Location' => 'El Bolsón', 'City' => 'el_bolson'];
}

beforeEach(function () {
    config(['currencies.dollar' => 'blue', 'harvesting.min_sale_price_usd' => 7000]);
    $this->travelTo('2026-12-18');
    ExchangeRate::create(['period' => '2026-11-01', 'dollar' => 'blue', 'ars_per_usd' => 1400]);
});

it('takes a house price in pesos too low to be real as dollars', function () {
    app(HouseImporter::class)->import([saleItem('$275.000')], saleSource());

    expect(House::sole())->price_amount->toBe('275000.00')->price_currency->toBe('USD');
});

it('takes a land price in pesos too low to be real as dollars, with the latest stored rate', function () {
    app(LandImporter::class)->import([saleItem('$75.000')], saleSource());

    expect(Land::sole()->price_currency)->toBe('USD');
});

it('keeps a sale price in pesos that is worth at least the minimum in dollars', function () {
    app(LandImporter::class)->import([saleItem('$45.000.000')], saleSource());

    expect(Land::sole())->price_amount->toBe('45000000.00')->price_currency->toBe('ARS');
});

it('keeps pesos when no dollar rate is stored', function () {
    ExchangeRate::query()->delete();

    app(HouseImporter::class)->import([saleItem('$275.000')], saleSource());

    expect(House::sole()->price_currency)->toBe('ARS');
});

it('does not touch rental prices', function () {
    app(RentalImporter::class)->import([saleItem('$275.000')], saleSource());

    expect(Rental::sole()->price_currency)->toBe('ARS');
});

it('corrects the lands and houses stored in pesos before the rule, history included', function () {
    $land = Land::create(['source' => 'https://example.com/p/1', 'content' => 'Lote', 'site_path' => 'x', 'price' => '$25.000', 'price_amount' => 25000, 'price_currency' => 'ARS', 'pending_price' => '$25.000', 'pending_price_amount' => 25000, 'pending_price_currency' => 'ARS']);
    $land->priceChanges()->create(['price' => '$25.000', 'price_amount' => 25000, 'price_currency' => 'ARS', 'match_method' => 'created', 'match_confidence' => 1, 'observed_at' => '2026-11-10']);
    $realPesos = House::create(['source' => 'https://example.com/p/2', 'content' => 'Casa', 'site_path' => 'x', 'price' => '$150.000.000', 'price_amount' => 150000000, 'price_currency' => 'ARS']);

    $this->artisan('harvesting:correct-sale-currency')->expectsOutputToContain('1 listings corrected')->assertSuccessful();

    expect($land->fresh())->price_currency->toBe('USD')->pending_price_currency->toBe('USD')
        ->and($land->priceChanges()->sole()->price_currency)->toBe('USD')
        ->and($realPesos->fresh()->price_currency)->toBe('ARS');

    $this->artisan('harvesting:correct-sale-currency')->expectsOutputToContain('0 listings corrected');
});
