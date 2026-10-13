<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Modul 3 — currency master (1.3.4).
 *
 * A small whitelist of well-known currencies, each with its display code,
 * symbol and where the symbol sits relative to the number. The app still
 * defaults to IDR (Rp in front); switching currency here re-skins every
 * `Money::rupiah()` call app-wide without touching stored values.
 */
final class CurrencyCatalog
{
    /** @var list<array{code: string, symbol: string, before: bool, name: string}> */
    private const CURRENCIES = [
        ['code' => 'IDR', 'symbol' => 'Rp',   'before' => true,  'name' => 'Rupiah Indonesia'],
        ['code' => 'USD', 'symbol' => '$',    'before' => true,  'name' => 'Dolar AS'],
        ['code' => 'EUR', 'symbol' => '€',    'before' => false, 'name' => 'Euro'],
        ['code' => 'GBP', 'symbol' => '£',    'before' => true,  'name' => 'Pound Sterling'],
        ['code' => 'JPY', 'symbol' => '¥',    'before' => true,  'name' => 'Yen Jepang'],
        ['code' => 'SGD', 'symbol' => 'S$',   'before' => true,  'name' => 'Dolar Singapura'],
        ['code' => 'MYR', 'symbol' => 'RM',   'before' => true,  'name' => 'Ringgit Malaysia'],
        ['code' => 'CNY', 'symbol' => '¥',    'before' => false, 'name' => 'Yuan Tiongkok'],
    ];

    /** @return list<array{code: string, symbol: string, before: bool, name: string}> */
    public static function all(): array
    {
        return self::CURRENCIES;
    }

    /** @return array{code: string, symbol: string, before: bool, name: string}|null */
    public static function find(string $code): ?array
    {
        foreach (self::CURRENCIES as $c) {
            if ($c['code'] === $code) {
                return $c;
            }
        }

        return null;
    }

    public static function codes(): array
    {
        return array_column(self::CURRENCIES, 'code');
    }

    /** The active currency definition; defaults to IDR when unset. */
    public static function active(): array
    {
        return self::find((string) Setting::get('currency.code', 'IDR')) ?? self::CURRENCIES[0];
    }

    /** Where the symbol sits; stored explicitly on save, defaults per catalog. */
    public static function symbolBefore(): bool
    {
        return (bool) Setting::get('currency.symbol_before', true);
    }
}