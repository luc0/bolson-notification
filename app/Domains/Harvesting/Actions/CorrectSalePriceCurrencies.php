<?php

namespace App\Domains\Harvesting\Actions;

use App\Domains\Harvesting\Support\SalePriceCurrency;
use App\Domains\Houses\Models\House;
use App\Domains\Lands\Models\Land;
use App\Domains\Rentals\Data\ParsedPrice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * One-off fix of the lands and houses stored before SalePriceCurrency existed: a sale price in pesos too low to be
 * real ("$25.000" for a lot) was dollars. Corrects the current price, the pending one and the whole history (Market
 * counts the first known price), comparing each one with the dollar of the month it was seen. Safe to run again.
 */
class CorrectSalePriceCurrencies
{
    public function __construct(private readonly SalePriceCurrency $salePriceCurrency) {}

    /**
     * @return int listings corrected.
     */
    public function handle(): int
    {
        return $this->correct(Land::class) + $this->correct(House::class);
    }

    /**
     * @param  class-string<Land|House>  $model
     */
    private function correct(string $model): int
    {
        $correctedCount = 0;

        $model::query()
            ->where(fn ($query) => $query->where('price_currency', 'ARS')->orWhere('pending_price_currency', 'ARS')
                ->orWhereHas('priceChanges', fn ($query) => $query->where('price_currency', 'ARS')))
            ->with('priceChanges')
            ->each(function (Land|House $listing) use (&$correctedCount) {
                $wasCorrected = DB::transaction(fn () => $this->correctListing($listing));
                $correctedCount += $wasCorrected ? 1 : 0;
            });

        return $correctedCount;
    }

    private function correctListing(Land|House $listing): bool
    {
        $seenAt = CarbonImmutable::parse($listing->created_at);
        $changes = [
            ...$listing->priceChanges->map(fn (Model $change) => [$change, 'price', CarbonImmutable::parse($change->observed_at)]),
            [$listing, 'price', $seenAt],
            [$listing, 'pending_price', CarbonImmutable::now()],
        ];

        $wasCorrected = false;
        foreach ($changes as [$row, $prefix, $at]) {
            $wasCorrected = $this->correctPrice($row, $prefix, $listing->source, $at) || $wasCorrected;
        }

        return $wasCorrected;
    }

    private function correctPrice(Model $row, string $prefix, string $link, CarbonImmutable $seenAt): bool
    {
        $amount = $row->{"{$prefix}_amount"};
        $isPesos = $amount !== null && $row->{"{$prefix}_currency"} === 'ARS';
        if (! $isPesos) {
            return false;
        }

        $price = new ParsedPrice($row->{$prefix}, (float) $amount, 'ARS');
        $isDollars = $this->salePriceCurrency->correct($price, $link, $seenAt)->currency === 'USD';
        if (! $isDollars) {
            return false;
        }

        $row->update(["{$prefix}_currency" => 'USD']);

        return true;
    }
}
