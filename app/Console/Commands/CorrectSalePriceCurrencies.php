<?php

namespace App\Console\Commands;

use App\Domains\Harvesting\Actions\CorrectSalePriceCurrencies as CorrectSalePriceCurrenciesAction;
use Illuminate\Console\Command;

class CorrectSalePriceCurrencies extends Command
{
    protected $signature = 'harvesting:correct-sale-currency';

    protected $description = 'Takes as dollars the land and house prices stored in pesos that are too low to be real ("$25.000"). Needs the dollar rates (market:snapshot). Safe to run again.';

    public function handle(CorrectSalePriceCurrenciesAction $correctSalePriceCurrencies): int
    {
        $correctedCount = $correctSalePriceCurrencies->handle();
        $this->info("{$correctedCount} listings corrected. If any, run market:snapshot --backfill.");

        return self::SUCCESS;
    }
}
