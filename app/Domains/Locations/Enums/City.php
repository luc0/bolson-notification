<?php

namespace App\Domains\Locations\Enums;

/**
 * Cities we store listings for: the ones of the Comarca Andina, plus Bariloche (outside the Comarca, being tested).
 * Cities in config('locations.hidden_cities') are left out of the listings, the filters and the notifications,
 * but still get their own line in Análisis (Market).
 */
enum City: string
{
    case ElBolson = 'el_bolson';
    case LagoPuelo = 'lago_puelo';
    case ElHoyo = 'el_hoyo';
    case Epuyen = 'epuyen';
    case Cholila = 'cholila';
    case Bariloche = 'bariloche';

    /**
     * @return string[]
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Cities shown in the listings and their filters, in the enum order.
     *
     * @return self[]
     */
    public static function listed(): array
    {
        return array_values(array_filter(self::cases(), fn (self $city) => $city->isListed()));
    }

    /**
     * @return string[] values of the cities left out of the listings.
     */
    public static function hiddenValues(): array
    {
        return array_column(array_filter(self::cases(), fn (self $city) => ! $city->isListed()), 'value');
    }

    public function isListed(): bool
    {
        return ! in_array($this->value, config('locations.hidden_cities', []), true);
    }

    /**
     * Whether it belongs to the Comarca Andina: only those make up "Toda la Comarca" in Análisis.
     */
    public function isInComarca(): bool
    {
        return $this !== self::Bariloche;
    }

    public function label(): string
    {
        return match ($this) {
            self::ElBolson => 'El Bolsón',
            self::LagoPuelo => 'Lago Puelo',
            self::ElHoyo => 'El Hoyo',
            self::Epuyen => 'Epuyén',
            self::Cholila => 'Cholila',
            self::Bariloche => 'Bariloche',
        };
    }

    /**
     * Ways the agencies write the city, normalized (lowercase, no accents).
     *
     * @return string[]
     */
    public function aliases(): array
    {
        return match ($this) {
            self::ElBolson => ['el bolson', 'bolson'],
            self::LagoPuelo => ['lago puelo', 'puelo'],
            self::ElHoyo => ['el hoyo'],
            self::Epuyen => ['epuyen'],
            self::Cholila => ['cholila'],
            // Comarca listings name it as a reference ("a 120 km de Bariloche", "Depto. Bariloche"): CityResolver
            // prefers a Comarca city when both are named.
            self::Bariloche => ['san carlos de bariloche', 'bariloche'],
        };
    }

    /**
     * Known neighborhoods (barrios / parajes) that only exist in this city: they identify the city
     * even when the listing doesn't name it. Only add names you're sure about.
     *
     * @return string[] canonical names
     */
    public function neighborhoods(): array
    {
        return match ($this) {
            self::ElBolson => ['Mallín Ahogado', 'Villa Turismo', 'Los Abedules', 'Las Quintas', 'Arrayanes', 'Barrio Venzano', 'Costanera Sur', 'Buena Vista'],
            self::LagoPuelo => ['Las Golondrinas', 'Entre Ríos'],
            self::Bariloche => ['Melipal', 'Arelauquen', 'Villa Los Coihues', 'Llao Llao', 'Colonia Suiza', 'Villa Campanario', 'Solares del Este', 'Las Victorias', 'Pájaro Azul'],
            self::ElHoyo, self::Epuyen, self::Cholila => [],
        };
    }
}
