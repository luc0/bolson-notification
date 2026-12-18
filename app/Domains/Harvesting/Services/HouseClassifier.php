<?php

namespace App\Domains\Harvesting\Services;

use App\Domains\Houses\Models\House;
use App\Domains\Locations\Enums\City;
use App\Domains\Locations\Support\CityResolver;
use App\Domains\Sources\Data\Source;

/**
 * Sets what the filters use (city, neighborhood) from the house's own texts first, then the value
 * it already had, then the source's default city (only sources filtered by city) and last the AI's guess.
 * Without any of them the city stays unknown, and the house is shown nowhere (ADR-009).
 */
class HouseClassifier
{
    public function __construct(private readonly CityResolver $cityResolver) {}

    /**
     * @param  City|null  $aiCity  city the AI deduced on extraction (e.g. from a neighborhood), null on reclassify.
     */
    public function classify(House $house, ?Source $source, ?City $aiCity = null): void
    {
        $location = $this->cityResolver->resolve([$house->location, $house->content]);
        $sourceDefaultCity = City::tryFrom((string) $source?->defaultCity);

        $house->update([
            'city' => $location->city ?? $house->city ?? $sourceDefaultCity ?? $aiCity,
            'neighborhood' => $location->neighborhood ?? $house->neighborhood,
        ]);
    }
}
