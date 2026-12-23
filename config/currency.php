<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    | Base currency used to store amounts in the database and returned by
    | default in API responses. Override via APP_CURRENCY in .env or per
    | request using ?currency=XXX or the X-Currency HTTP header.
    */
    'default' => env('APP_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Supported Currencies
    |--------------------------------------------------------------------------
    | Each currency defines formatting metadata, conversion rate relative to
    | the USD base, and sensible validation bounds.
    */
    'supported' => [
        'USD' => [
            'code' => 'USD',
            'symbol' => '$',
            'name' => 'Dólar estadounidense',
            'locale' => 'en-US',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'rate_from_usd' => 1.0,
            'min_amount' => 0.25,
            'max_amount' => 1000.0,
            'low_balance_threshold' => 5.0,
        ],
        'EUR' => [
            'code' => 'EUR',
            'symbol' => '€',
            'name' => 'Euro',
            'locale' => 'es-ES',
            'decimals' => 2,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
            'rate_from_usd' => 0.92,
            'min_amount' => 0.25,
            'max_amount' => 1000.0,
            'low_balance_threshold' => 5.0,
        ],
        'COP' => [
            'code' => 'COP',
            'symbol' => '$',
            'name' => 'Peso colombiano',
            'locale' => 'es-CO',
            'decimals' => 0,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
            'rate_from_usd' => 4000.0,
            'min_amount' => 100.0,
            'max_amount' => 500000.0,
            'low_balance_threshold' => 5000.0,
        ],
        'MXN' => [
            'code' => 'MXN',
            'symbol' => '$',
            'name' => 'Peso mexicano',
            'locale' => 'es-MX',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'rate_from_usd' => 17.5,
            'min_amount' => 5.0,
            'max_amount' => 10000.0,
            'low_balance_threshold' => 80.0,
        ],
        'PEN' => [
            'code' => 'PEN',
            'symbol' => 'S/',
            'name' => 'Sol peruano',
            'locale' => 'es-PE',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'rate_from_usd' => 3.75,
            'min_amount' => 1.0,
            'max_amount' => 2000.0,
            'low_balance_threshold' => 18.0,
        ],
    ],
];
