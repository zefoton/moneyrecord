<?php

namespace App\Models;

/**
 * Canonical transaction-type vocabulary.
 */
enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Income   => 'Pemasukan',
            self::Expense  => 'Pengeluaran',
            self::Transfer => 'Transfer',
        };
    }

    /**
     * Effect on the SOURCE asset balance.
     */
    public function sourceDelta(float $amount): float
    {
        return $this === self::Income ? $amount : -$amount;
    }

    /**
     * Effect on the DESTINATION asset. Only transfers move money onward.
     */
    public function destinationDelta(float $amount): float
    {
        return $this === self::Transfer ? $amount : 0.0;
    }

    public function requiresCategory(): bool
    {
        return $this !== self::Transfer;
    }

    public function requiresDestination(): bool
    {
        return $this === self::Transfer;
    }
}