<?php

namespace App\Support;

/**
 * Money formatting helpers — Indonesian style: "Rp 1.234.567".
 *
 * Money is never a float internally (see BalanceService, which works in
 * integer cents); these helpers are for display only.
 */
final class Money
{
    public static function rupiah(int|float|string|null $amount, bool $withPrefix = true): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = number_format(abs($value), 0, ',', '.');
        $sign = $value < 0 ? '-' : '';

        if (! $withPrefix) {
            return "{$sign}{$formatted}";
        }

        // Modul 3 (1.3.4): the symbol and its position follow the active
        // currency master setting; default remains "Rp 1.234.567".
        $currency = CurrencyCatalog::active();
        $symbol = $currency['symbol'];

        return CurrencyCatalog::symbolBefore()
            ? "{$sign}{$symbol} {$formatted}"
            : "{$sign}{$formatted} {$symbol}";
    }

    /** Active currency symbol (e.g. "Rp", "$") for form input affixes. */
    public static function symbol(): string
    {
        return CurrencyCatalog::active()['symbol'];
    }

    /** Compact form for chart axes: 1_500_000 -> "1,5 jt". */
    public static function compact(int|float|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $sign = $value < 0 ? '-' : '';
        $abs = abs($value);

        return match (true) {
            $abs >= 1_000_000_000 => $sign.number_format($abs / 1_000_000_000, 1, ',', '.').' M',
            $abs >= 1_000_000     => $sign.number_format($abs / 1_000_000, 1, ',', '.').' jt',
            $abs >= 1_000         => $sign.number_format($abs / 1_000, 0, ',', '.').' rb',
            default               => $sign.number_format($abs, 0, ',', '.'),
        };
    }

    /** Parse a user-typed amount. Accepts "1.234", "1.234,56", "1234.56". */
    public static function parse(int|float|string|null $amount): float
    {
        if ($amount === null || $amount === '') {
            return 0.0;
        }

        $clean = preg_replace('/[^0-9,.-]/', '', (string) $amount) ?? '';

        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            $clean = strrpos($clean, ',') > strrpos($clean, '.')
                ? str_replace(['.', ','], ['', '.'], $clean)
                : str_replace(',', '', $clean);
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }

        return (float) $clean;
    }

    /** Percentage of $value against $total, clamped to 0..100 and safe at 0. */
    public static function percent(float $value, float $total): float
    {
        if ($total <= 0.0) {
            return 0.0;
        }

        return max(0.0, min(100.0, round(($value / $total) * 100, 2)));
    }

    /** Human file size ("1,2 MB") for log and backup listings. */
    public static function bytes(int|float|null $bytes): string
    {
        $value = (float) ($bytes ?? 0);

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = (int) floor(log(max($value, 1), 1024));

        return match (true) {
            $i >= 0 && $i < count($units) => round($value / (1024 ** $i), 1).' '.$units[$i],
            default => number_format($value).' B',
        };
    }
}
