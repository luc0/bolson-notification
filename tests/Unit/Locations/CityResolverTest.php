<?php

use App\Domains\Locations\Enums\City;
use App\Domains\Locations\Support\CityResolver;

it('resolves city and neighborhood from real listing texts', function (array $texts, ?City $city, ?string $neighborhood) {
    $resolved = (new CityResolver)->resolve($texts);

    expect($resolved->city)->toBe($city)
        ->and($resolved->neighborhood)->toBe($neighborhood);
})->with([
    'city with province' => [['El Bolsón, Rio Negro'], City::ElBolson, null],
    'without accent' => [['El Bolson'], City::ElBolson, null],
    'address' => [['AVDA. SAN MARTIN al 2500, El Bolsón'], City::ElBolson, null],
    'city and neighborhood' => [['El Bolsón, Mallín Ahogado'], City::ElBolson, 'Mallín Ahogado'],
    'neighborhood in uppercase' => [['MALLIN AHOGADO S/N, El Bolsón'], City::ElBolson, 'Mallín Ahogado'],
    'neighborhood only' => [['Villa Turismo'], City::ElBolson, 'Villa Turismo'],
    'lago puelo' => [['Lago Puelo, Centro'], City::LagoPuelo, null],
    'lago puelo paraje' => [['Paraje Entre Ríos, Lago Puelo'], City::LagoPuelo, 'Entre Ríos'],
    'lago puelo department' => [['Lago Puelo, Cushamen'], City::LagoPuelo, null],
    'other cities' => [['Casa en El Hoyo'], City::ElHoyo, null],
    'epuyen with accent' => [['Cabaña en Epuyén'], City::Epuyen, null],
    'unknown' => [['Centro'], null, null],
    'falls back to the title' => [['Centro', 'Departamento en Alquiler en Centro, El Bolson'], City::ElBolson, null],
    'first text wins' => [['Lago Puelo', 'a 15 km de El Bolsón'], City::LagoPuelo, null],
    'first city in the text wins' => [['Lago Puelo, a 15 km de El Bolsón'], City::LagoPuelo, null],
    'empty' => [[null, ''], null, null],
    'neighborhood name of another city' => [['Lago Puelo, local sobre Av. Arrayanes'], City::LagoPuelo, null],
    'bariloche' => [['Departamento en Bariloche, Centro'], City::Bariloche, null],
    'san carlos de bariloche' => [['San Carlos de Bariloche, Río Negro'], City::Bariloche, null],
    'bariloche as a reference' => [['El Bolsón, a 120 km de Bariloche'], City::ElBolson, null],
    'bariloche written first as a reference' => [['A 2 horas de Bariloche, casa en Lago Puelo'], City::LagoPuelo, null],
    'department name' => [['Bariloche', 'Casa en El Bolsón'], City::ElBolson, null],
    'bariloche next to a comarca neighborhood' => [['Mallín Ahogado, a 2 horas de Bariloche'], City::ElBolson, 'Mallín Ahogado'],
]);

it('does not match partial words', function () {
    expect((new CityResolver)->resolve(['Bolsonero'])->city)->toBeNull();
});
