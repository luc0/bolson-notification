<?php

namespace App\Domains\Locations\Support;

use App\Domains\Locations\Data\ResolvedLocation;
use App\Domains\Locations\Enums\City;
use Illuminate\Support\Str;

/**
 * Finds the city and neighborhood of a rental in its texts (location, title...) by matching
 * city aliases and known neighborhoods. Deterministic and evidence-based: never guesses.
 */
class CityResolver
{
    /**
     * @param  array<int, string|null>  $texts  most reliable first (e.g. location, then title).
     */
    public function resolve(array $texts): ResolvedLocation
    {
        $normalizedTexts = array_values(array_filter(array_map(fn (?string $text) => $this->normalize($text), $texts)));

        $explicitCity = $this->findCity($normalizedTexts);
        $neighborhood = $this->findNeighborhood($normalizedTexts);

        // e.g. "Mallín Ahogado, a 2 horas de Bariloche": a city outside the Comarca is only a reference there.
        $isReferenceOutsideComarca = $explicitCity?->isInComarca() === false && $neighborhood !== null;
        if ($isReferenceOutsideComarca) {
            return $neighborhood;
        }

        // e.g. "Av. Arrayanes, Lago Puelo" is a street there, not the Arrayanes neighborhood of El Bolsón.
        $isNeighborhoodOfAnotherCity = $explicitCity !== null && $neighborhood?->city !== $explicitCity;
        if ($isNeighborhoodOfAnotherCity) {
            return new ResolvedLocation($explicitCity);
        }

        return new ResolvedLocation($explicitCity ?? $neighborhood?->city, $neighborhood?->neighborhood);
    }

    /**
     * The first city named in the most reliable text. A Comarca city named in any text beats one outside the
     * Comarca: Comarca listings name Bariloche as a reference ("a 120 km de Bariloche", "Depto. Bariloche").
     *
     * @param  string[]  $normalizedTexts
     */
    private function findCity(array $normalizedTexts): ?City
    {
        $cities = array_values(array_filter(array_map(fn (string $text) => $this->firstCityIn($text), $normalizedTexts)));

        return collect($cities)->first(fn (City $city) => $city->isInComarca()) ?? $cities[0] ?? null;
    }

    /**
     * When a text names more than one city, the one written first wins, Comarca cities before the others.
     */
    private function firstCityIn(string $text): ?City
    {
        $positions = [];
        foreach (City::cases() as $city) {
            $aliasPositions = array_filter(array_map(fn (string $alias) => $this->wordPosition($text, $alias), $city->aliases()), fn (?int $position) => $position !== null);
            if ($aliasPositions !== []) {
                $positions[$city->value] = min($aliasPositions);
            }
        }

        $comarcaPositions = array_filter($positions, fn (int $position, string $city) => City::from($city)->isInComarca(), ARRAY_FILTER_USE_BOTH);
        $candidates = $comarcaPositions !== [] ? $comarcaPositions : $positions;
        if ($candidates === []) {
            return null;
        }
        asort($candidates);

        return City::from(array_key_first($candidates));
    }

    /**
     * @param  string[]  $normalizedTexts
     * @return ResolvedLocation|null the neighborhood and the city it belongs to.
     */
    private function findNeighborhood(array $normalizedTexts): ?ResolvedLocation
    {
        foreach ($normalizedTexts as $text) {
            foreach (City::cases() as $city) {
                foreach ($city->neighborhoods() as $neighborhood) {
                    $isMentioned = $this->wordPosition($text, $this->normalize($neighborhood)) !== null;
                    if ($isMentioned) {
                        return new ResolvedLocation($city, $neighborhood);
                    }
                }
            }
        }

        return null;
    }

    private function wordPosition(string $text, string $words): ?int
    {
        $found = preg_match('/\b'.preg_quote($words, '/').'\b/', $text, $matches, PREG_OFFSET_CAPTURE) === 1;
        if (! $found) {
            return null;
        }

        return $matches[0][1];
    }

    private function normalize(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        return Str::of($text)->ascii()->lower()->squish()->toString();
    }
}
