<?php

namespace App\Support;

use Illuminate\Http\Request;

class Currency
{
    public static function active(?Request $request = null): array
    {
        $supported = config('currency.supported', []);
        $defaultCode = strtoupper((string) config('currency.default', 'USD'));

        $requested = null;
        if ($request) {
            $requested = $request->query('currency') ?: $request->header('X-Currency');
        }

        $code = $requested ? strtoupper(trim((string) $requested)) : $defaultCode;

        if (isset($supported[$code])) {
            return $supported[$code];
        }

        return $supported[$defaultCode] ?? $supported['USD'] ?? [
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
        ];
    }

    public static function convertFromBase(float $baseUsdAmount, ?array $currency = null): float
    {
        $curr = $currency ?? self::active();
        $rate = (float) ($curr['rate_from_usd'] ?? 1.0);
        $decimals = (int) ($curr['decimals'] ?? 2);

        return round($baseUsdAmount * $rate, $decimals);
    }

    public static function convertToBase(float $amount, ?array $currency = null): float
    {
        $curr = $currency ?? self::active();
        $rate = (float) ($curr['rate_from_usd'] ?? 1.0);
        if ($rate <= 0) {
            return round($amount, 2);
        }

        return round($amount / $rate, 2);
    }

    public static function format(float $amount, ?array $currency = null): string
    {
        $curr = $currency ?? self::active();
        $symbol = (string) ($curr['symbol'] ?? '$');
        $decimals = (int) ($curr['decimals'] ?? 2);
        $decSep = (string) ($curr['decimal_separator'] ?? '.');
        $thouSep = (string) ($curr['thousands_separator'] ?? ',');

        return $symbol.number_format($amount, $decimals, $decSep, $thouSep);
    }

    public static function meta(?array $currency = null): array
    {
        $curr = $currency ?? self::active();

        return [
            'code' => $curr['code'],
            'symbol' => $curr['symbol'],
            'name' => $curr['name'],
            'locale' => $curr['locale'],
            'decimals' => (int) $curr['decimals'],
            'rateFromUsd' => (float) $curr['rate_from_usd'],
        ];
    }

    public static function allMeta(): array
    {
        $supported = config('currency.supported', []);

        return array_values(array_map(fn ($curr) => self::meta($curr), $supported));
    }
}
