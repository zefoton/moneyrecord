<?php

namespace App\Models;

/**
 * Canonical asset type vocabulary.
 */
enum AssetType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Investment = 'investment';
    case Other = 'other';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Cash        => 'Tunai',
            self::Bank        => 'Bank',
            self::Investment  => 'Investasi',
            self::Other       => 'Lainnya',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash        => 'fa-solid fa-money-bill-wave',
            self::Bank        => 'fa-solid fa-building-columns',
            self::Investment  => 'fa-solid fa-chart-line',
            self::Other       => 'fa-solid fa-wallet',
        };
    }
}