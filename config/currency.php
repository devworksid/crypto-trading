<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fiat Conversion Rates (Mock)
    |--------------------------------------------------------------------------
    |
    | Units of each currency per 1 USDT. Used only for the deposit form so a
    | user can type a fiat amount (e.g. Rupiah) and have it converted to the
    | USDT amount that actually gets credited to their wallet. Swap these for
    | a live FX provider later without touching the deposit flow itself.
    |
    */
    'rates' => [
        'IDR' => 16300,
        'USD' => 1,
        'SGD' => 1.35,
        'MYR' => 4.70,
        'EUR' => 0.92,
    ],

    'labels' => [
        'IDR' => 'Rupiah (IDR)',
        'USD' => 'US Dollar (USD)',
        'SGD' => 'Singapore Dollar (SGD)',
        'MYR' => 'Ringgit Malaysia (MYR)',
        'EUR' => 'Euro (EUR)',
    ],

    'default' => 'IDR',
];
