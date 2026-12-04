<?php

namespace App\Domains\Rentals\Models;

use App\Domains\Locations\Enums\City;
use App\Domains\Rentals\Enums\PriceRange;
use App\Domains\Rentals\Enums\PropertyUse;
use App\Domains\Rentals\Enums\Utility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rental extends Model
{
    public const OLD_AFTER_MONTHS = 3;

    // Rooms filter: this value and above are grouped as "4+".
    public const MANY_ROOMS = 4;

    protected $fillable = [
        'source',
        'external_id',
        'content',
        'title',
        'description',
        'price',
        'price_amount',
        'price_currency',
        'pending_price',
        'pending_price_amount',
        'pending_price_currency',
        'location',
        'city',
        'neighborhood',
        'property_use',
        'rooms',
        'bathrooms',
        'source_path',
        'active',
        'deactivated_at',
        'site_path',
        'image_url',
        'image_checked_url',
        'rented_at',
        'covered_area',
        'total_area',
        'bedrooms',
        'parking_spaces',
        'age_years',
        'services',
        'details_fetched_at',
        'details_attempts',
    ];

    protected $casts = [
        'city' => City::class,
        'property_use' => PropertyUse::class,
        'price_amount' => 'decimal:2',
        'pending_price_amount' => 'decimal:2',
        'active' => 'boolean',
        'deactivated_at' => 'datetime',
        'rented_at' => 'datetime',
        'rooms' => 'integer',
        'bathrooms' => 'integer',
        'bedrooms' => 'integer',
        'parking_spaces' => 'integer',
        'age_years' => 'integer',
        'covered_area' => 'float',
        'total_area' => 'float',
        'services' => 'array',
        'details_fetched_at' => 'datetime',
    ];

    public function priceChanges(): HasMany
    {
        return $this->hasMany(RentalPriceChange::class);
    }

    /**
     * The first price it was seen with (what Market counts for the month it was published).
     */
    public function firstKnownPrice(): HasOne
    {
        return $this->hasOne(RentalPriceChange::class)->ofMany(
            ['id' => 'min'],
            fn ($query) => $query->whereNotNull('price_amount'),
        );
    }

    /**
     * The last known price that differs from the current one (needs `priceChanges`, eager load it in lists).
     */
    public function previousPrice(): ?RentalPriceChange
    {
        return $this->priceChanges
            ->sortByDesc('id')
            ->first(fn (RentalPriceChange $change) => $change->price_amount !== null
                && ($change->price_amount !== $this->price_amount || $change->price_currency !== $this->price_currency));
    }

    public function hasPriceDrop(): bool
    {
        $previous = $this->previousPrice();
        $isComparable = $previous !== null && $this->price_amount !== null && $previous->price_currency === $this->price_currency;
        if (! $isComparable) {
            return false;
        }

        return (float) $this->price_amount < (float) $previous->price_amount;
    }

    /**
     * @param  array<int, City|null>  $cities  null = rentals without a known city.
     */
    public function scopeByCity($query, array $cities)
    {
        $knownCities = array_values(array_filter($cities));
        $includesUnknown = in_array(null, $cities, true);

        return $query->where(function ($query) use ($knownCities, $includesUnknown) {
            $query->whereIn('city', $knownCities)
                ->when($includesUnknown, fn ($query) => $query->orWhereNull('city'));
        });
    }

    /**
     * @param  array<int, PropertyUse|null>  $uses  null = rentals whose use couldn't be resolved.
     */
    public function scopeByPropertyUse($query, array $uses)
    {
        $knownUses = array_values(array_filter($uses));
        $includesUnknown = in_array(null, $uses, true);

        return $query->where(function ($query) use ($knownUses, $includesUnknown) {
            $query->whereIn('property_use', $knownUses)
                ->when($includesUnknown, fn ($query) => $query->orWhereNull('property_use'));
        });
    }

    public function scopeByPriceRange($query, PriceRange $range)
    {
        [$currency, $min, $max] = $range->bounds();

        return $query->where('price_currency', $currency)
            ->whereNotNull('price_amount')
            ->when($min !== null, fn ($query) => $query->where('price_amount', '>=', $min))
            ->when($max !== null, fn ($query) => $query->where('price_amount', '<', $max));
    }

    /**
     * @param  int[]  $rooms  `4` means 4 or more.
     */
    public function scopeByRooms($query, array $rooms)
    {
        $exactRooms = array_values(array_filter($rooms, fn (int $count) => $count < self::MANY_ROOMS));
        $includesMany = in_array(self::MANY_ROOMS, $rooms, true);

        return $query->where(function ($query) use ($exactRooms, $includesMany) {
            $query->whereIn('rooms', $exactRooms)
                ->when($includesMany, fn ($query) => $query->orWhere('rooms', '>=', self::MANY_ROOMS));
        });
    }

    public function scopeWithUtility($query, Utility $utility)
    {
        return $query->whereJsonContains('services', $utility->value);
    }

    /**
     * Prices in pesos first, then dollars, then "Consultar precio"; by amount within each currency
     * (mixing them would put U$S 550 before $250.000).
     */
    public function scopeOrderByPrice($query, string $direction = 'asc')
    {
        return $query
            ->orderByRaw("case when price_currency = 'ARS' and price_amount is not null then 0 when price_currency = 'USD' and price_amount is not null then 1 else 2 end")
            ->orderBy('price_amount', $direction);
    }

    /**
     * "Mallín Ahogado, El Bolsón"; the raw location when the city is unknown.
     */
    public function locationLabel(): ?string
    {
        if ($this->city === null) {
            return $this->location;
        }

        return collect([$this->neighborhood, $this->city->label()])->filter()->implode(', ');
    }

    public function isRented(): bool
    {
        return $this->rented_at !== null;
    }

    /**
     * Whether its city is shown in the listings (see scopeListed()); unknown city is shown.
     */
    public function isListed(): bool
    {
        return $this->city?->isListed() ?? true;
    }

    public function isAvailable(): bool
    {
        return $this->active && ! $this->isRented();
    }

    /**
     * Leaves out the cities hidden from the listings (config locations.hidden_cities); unknown city stays.
     */
    public function scopeListed($query)
    {
        return $query->where(fn ($query) => $query->whereNull('city')->orWhereNotIn('city', City::hiddenValues()));
    }

    public function scopeAvailable($query)
    {
        return $query->where('active', true)->whereNull('rented_at');
    }

    /**
     * "$420.000" / "U$S 550" when parsed, the agency's raw text ("Consultar") otherwise.
     */
    public function formattedPrice(): ?string
    {
        if ($this->price_amount !== null) {
            $symbol = $this->price_currency === 'USD' ? 'U$S ' : '$';

            return $symbol.number_format((float) $this->price_amount, 0, ',', '.');
        }

        // Raw text is only worth showing when it's a message ("Consultar"), not a placeholder ("$1", "N/A").
        $hasMeaningfulRawPrice = $this->price !== null
            && preg_match('/\d/', $this->price) !== 1
            && preg_match('/^(n\/?a|null|-+)$/i', trim($this->price)) !== 1;
        if (! $hasMeaningfulRawPrice) {
            return null;
        }

        return $this->price;
    }

    /**
     * @return string[] e.g. ["📐 45 m² cubiertos", "🛏️ 2 ambientes · 1 dormitorio", "🚿 1 baño", "🚗 1 cochera", "🏗️ 6 años"]
     */
    public function specs(): array
    {
        $rooms = array_filter([
            $this->countLabel($this->rooms, 'ambiente', 'ambientes'),
            $this->countLabel($this->bedrooms, 'dormitorio', 'dormitorios'),
        ]);
        $areas = array_filter([
            $this->covered_area ? $this->formatArea($this->covered_area).' cubiertos' : null,
            $this->total_area ? $this->formatArea($this->total_area).' de terreno' : null,
        ]);
        $bathrooms = $this->countLabel($this->bathrooms, 'baño', 'baños');
        $parkingSpaces = $this->countLabel($this->parking_spaces, 'cochera', 'cocheras');

        return array_values(array_filter([
            $areas ? '📐 '.implode(' · ', $areas) : null,
            $rooms ? '🛏️ '.implode(' · ', $rooms) : null,
            $bathrooms ? '🚿 '.$bathrooms : null,
            $parkingSpaces ? '🚗 '.$parkingSpaces : null,
            $this->ageLabel(),
        ]));
    }

    /**
     * @return string[] labels of the services stated by the agency, most important first.
     */
    public function serviceLabels(): array
    {
        $services = $this->services ?? [];

        return collect(Utility::cases())
            ->filter(fn (Utility $utility) => in_array($utility->value, $services, true))
            ->map(fn (Utility $utility) => $utility->label())
            ->values()
            ->all();
    }

    private function countLabel(?int $count, string $singular, string $plural): ?string
    {
        if (! $count) {
            return null;
        }

        return $count.' '.($count === 1 ? $singular : $plural);
    }

    private function formatArea(float $squareMeters): string
    {
        return number_format($squareMeters, 0, ',', '.').' m²';
    }

    private function ageLabel(): ?string
    {
        if ($this->age_years === null) {
            return null;
        }

        if ($this->age_years === 0) {
            return '🏗️ A estrenar';
        }

        return '🏗️ '.$this->countLabel($this->age_years, 'año', 'años').' de antigüedad';
    }

    /**
     * created_at is when the scraper first found the rental, not the agency's publish date.
     */
    public function isOld(): bool
    {
        return $this->created_at <= now()->subMonths(self::OLD_AFTER_MONTHS);
    }

    public function detectedForHumans(): string
    {
        return $this->created_at->locale('es')->diffForHumans();
    }
}
