<?php

namespace App\Domains\Harvesting\Support;

use App\Domains\Currencies\Services\ExchangeRates;
use App\Domains\Rentals\Data\ParsedPrice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Some agencies publish sale prices in dollars with a bare "$" ("$275.000" for a house), which reads as pesos.
 * A house or land worth less than harvesting.min_sale_price_usd in pesos doesn't exist, so that amount is dollars.
 */
class SalePriceCurrency
{
    public function __construct(private readonly ExchangeRates $exchangeRates) {}

    /**
     * @param  CarbonImmutable|null  $seenAt  when the price was published (default now): compared with that month's dollar.
     */
    public function correct(ParsedPrice $price, string $link, ?CarbonImmutable $seenAt = null): ParsedPrice
    {
        $isPesos = $price->currency === 'ARS' && $price->amount !== null;
        if (! $isPesos) {
            return $price;
        }

        $arsPerUsd = $this->exchangeRates->latestArsPerUsd($seenAt ?? CarbonImmutable::now());
        if ($arsPerUsd === null) {
            Log::warning("⚠️ No dollar rate stored: can't check whether a sale price in pesos is in dollars: {$link}");

            return $price;
        }

        $isTooCheapInPesos = $price->amount / $arsPerUsd < config('harvesting.min_sale_price_usd');
        if (! $isTooCheapInPesos) {
            return $price;
        }

        Log::info("💱 Sale price {$price->raw} is too low in pesos, taken as dollars: {$link}");

        return new ParsedPrice($price->raw, $price->amount, 'USD');
    }
}
