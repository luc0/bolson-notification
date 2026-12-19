<?php

use App\Domains\Locations\Enums\City;
use App\Domains\Rentals\Models\Rental;

function listedRental(string $name, array $attributes = []): Rental
{
    return Rental::create(['source' => "https://example.com/{$name}", 'content' => "Rental {$name}", 'description' => '', 'active' => true, 'property_use' => 'residential', 'city' => City::ElBolson, ...$attributes]);
}

function pesos(int $amount): array
{
    return ['price' => '$'.$amount, 'price_amount' => $amount, 'price_currency' => 'ARS'];
}

beforeEach(function () {
    $this->actingAs(subscribedMember());
});

it('filters by price range in pesos and by dollars', function () {
    listedRental('cheap', pesos(350_000));
    listedRental('edge', pesos(400_000));
    listedRental('expensive', pesos(1_200_000));
    listedRental('dollars', ['price' => 'U$S 550', 'price_amount' => 550, 'price_currency' => 'USD']);
    listedRental('ask', ['price' => 'Consultar']);

    $this->get('/?price=up_to_400k')->assertSee('Rental cheap')->assertDontSee('Rental edge')->assertDontSee('Rental dollars');
    $this->get('/?price=400k_600k')->assertSee('Rental edge')->assertDontSee('Rental cheap');
    $this->get('/?price=over_900k')->assertSee('Rental expensive')->assertDontSee('Rental ask');
    $this->get('/?price=usd')->assertSee('Rental dollars')->assertDontSee('Rental cheap');

    $this->get('/')->assertSeeInOrder(['Hasta $400k (1)', '$400k–600k (1)', '+$900k (1)', 'En dólares (1)'])
        ->assertDontSee('$600k–900k');
});

it('filters by rooms, grouping 4 or more', function () {
    listedRental('one', ['rooms' => 1]);
    listedRental('two', ['rooms' => 2]);
    listedRental('five', ['rooms' => 5]);
    listedRental('unknown', ['rooms' => 0]);

    $this->get('/?rooms[]=1&rooms[]=4')
        ->assertSee('Rental one')
        ->assertSee('Rental five')
        ->assertDontSee('Rental two')
        ->assertDontSee('Rental unknown');

    $this->get('/')->assertSeeInOrder(['1 amb. (1)', '2 amb. (1)', '4+ amb. (1)']);
});

it('filters rentals with natural gas', function () {
    listedRental('gas', ['services' => ['electricity', 'natural_gas']]);
    listedRental('bottled', ['services' => ['bottled_gas']]);
    listedRental('no-data');

    $this->get('/?gas=1')
        ->assertSee('Rental gas')
        ->assertDontSee('Rental bottled')
        ->assertDontSee('Rental no-data');
});

it('sorts by price: pesos, then dollars, then without price', function () {
    listedRental('mid', pesos(600_000));
    listedRental('dollars', ['price' => 'U$S 550', 'price_amount' => 550, 'price_currency' => 'USD']);
    listedRental('ask', ['price' => 'Consultar']);
    listedRental('low', pesos(300_000));

    $this->get('/?sort=price_asc')->assertSeeInOrder(['Rental low', 'Rental mid', 'Rental dollars', 'Rental ask']);
    $this->get('/?sort=price_desc')->assertSeeInOrder(['Rental mid', 'Rental low', 'Rental dollars', 'Rental ask']);

    // The "Ordenar" menu names the current sort and lists them all; newest is the default and stays out of the URL.
    $page = $this->get('/')->assertSeeInOrder(['Ordenar:', 'Más nuevos', 'Más nuevos', 'Menor precio', 'Mayor precio']);
    $page->assertSee('href="'.e(route('rentals.index', ['sort' => 'price_asc'], false)).'"', false)
        ->assertSee('href="'.e(route('rentals.index', absolute: false)).'"', false);
    $this->get('/?sort=price_desc')->assertSeeInOrder(['Ordenar:', 'Mayor precio']);
});

it('keeps the other filters in the chip links', function () {
    listedRental('house', [...pesos(500_000), 'rooms' => 2]);

    $page = $this->get('/?price=400k_600k&rooms[]=2&sort=price_asc');

    // Price is single choice: the active chip clears it, keeping rooms and sort.
    $page->assertSee('href="'.e(route('rentals.index', ['rooms' => ['2'], 'sort' => 'price_asc'], false)).'#filtros"', false)
        // Default sort ("Más nuevos" in the menu) is not in the URL.
        ->assertSee('href="'.e(route('rentals.index', ['price' => '400k_600k', 'rooms' => ['2']], false)).'"', false)
        // The gas switch adds gas=1 to the current filters.
        ->assertSee('href="'.e(route('rentals.index', ['price' => '400k_600k', 'rooms' => ['2'], 'gas' => 1, 'sort' => 'price_asc'], false)).'#filtros"', false);
});

it('keeps only the cities in the row and puts use, price, rooms, gas and unavailable in the "Filtros" sheet', function () {
    listedRental('one', ['rooms' => 1]);

    $sheet = fn (string $url) => str($this->get($url)->getContent())->between('aria-label="Filtros">', '</template>')->toString();

    expect($sheet('/'))->toContain('Para vivir (1)', '1 amb. (1)', 'Con gas natural', 'No disponibles')
        ->not->toContain('El Bolsón (1)')
        // Chips in the sheet bring it back open after the reload.
        ->toContain('href="'.e(route('rentals.index', ['rooms' => ['1']], false)).'#filtros"');
    $this->get('/')->assertSee('El Bolsón (1)')->assertSee('Ver 1 resultado');
});

it('counts the active filters of the sheet on its button', function () {
    listedRental('one', ['rooms' => 1]);

    expect($this->get('/')->getContent())->not->toMatch('/Filtros\s+\(\d\)/');
    expect($this->get('/?uses=all')->getContent())->toMatch('/Filtros\s+\(1\)/');
    expect($this->get('/?rooms[]=1&include_inactive=1')->getContent())->toMatch('/Filtros\s+\(2\)/');
});

it('leaves the hidden cities and rentals of an unknown city out of the listing and the city filter', function () {
    config(['locations.hidden_cities' => ['bariloche']]);
    listedRental('bolson', ['city' => 'el_bolson']);
    listedRental('bariloche', ['city' => 'bariloche']);
    listedRental('unknown', ['city' => null]);

    $this->get('/')->assertSee('Rental bolson')->assertDontSee('Rental unknown')->assertDontSee('Rental bariloche')
        ->assertSee('El Bolsón (1)')->assertDontSee('Bariloche (1)');
    $this->get('/?city[]=bariloche')->assertDontSee('Rental bariloche');
});
