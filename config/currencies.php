<?php

/*
|--------------------------------------------------------------------------
| Currencies
|--------------------------------------------------------------------------
|
| Pesos per dollar (Currencies domain, exchange_rates table), used by Market to convert prices and by
| Harvesting to catch sale prices published in dollars with a bare "$".
|
| - dollar: dollar type (argentinadatos.com: "blue", "oficial", "bolsa"...). Real estate is priced with the
|   blue dollar. After changing it, run market:snapshot --backfill.
|
*/

return [

    'dollar' => env('CURRENCIES_DOLLAR', 'blue'),

];
