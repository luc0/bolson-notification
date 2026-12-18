<?php

namespace App\Domains\Harvesting\Support;

use App\Domains\Harvesting\Services\AiListingExtractor;
use App\Domains\Locations\Support\CityResolver;
use App\Domains\Sources\Data\Source;
use Illuminate\Support\Facades\Log;

/**
 * Drops the listings from places we don't cover (ADR-009): the AI says they're somewhere else ("other") and
 * nothing proves otherwise, neither their texts nor a source filtered by city (default_city).
 */
class CoveredAreaFilter
{
    public function __construct(private readonly CityResolver $cityResolver) {}

    /**
     * @param  array<int, mixed>  $items  as the AI returned them (invalid ones are kept: the importer reports them).
     * @return array<int, mixed>
     */
    public function filter(array $items, Source $source): array
    {
        return array_values(array_filter($items, fn (mixed $item) => ! $this->isOutOfArea($item, $source)));
    }

    private function isOutOfArea(mixed $item, Source $source): bool
    {
        $isFlaggedElsewhere = is_array($item) && ($item['City'] ?? null) === AiListingExtractor::OTHER_CITY;
        if (! $isFlaggedElsewhere) {
            return false;
        }

        $isProvenCovered = $source->defaultCity !== null
            || $this->cityResolver->resolve([$item['Location'] ?? null, $item['Content'] ?? null])->city !== null;
        if ($isProvenCovered) {
            return false;
        }

        Log::info('🗺️ Listing from a place we don\'t cover, not stored: '.($item['Link'] ?? $item['Content'] ?? 'unknown'));

        return true;
    }
}
