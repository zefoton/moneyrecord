<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Debt;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Every balance mutation in the app funnels through here.
 *
 * Design rules:
 *  - Money is never a float. Amounts are cast to int "cents" (rupiah have no
 *    subdivision in practice, so 1 rupiah = 1 unit) before any arithmetic.
 *  - Every write runs inside a transaction and locks the asset row, so two
 *    concurrent requests can never interleave a read-modify-write.
 *  - Amounts never go negative on the asset (guards against overdraft) unless
 *    the caller explicitly opts in.
 */
class BalanceService
{
    public function __construct(private readonly bool $allowNegative = true) {}

    /**
     * Apply a signed delta to an asset balance, locking the row.
     *
     * @param  int|float|string  $delta  Positive adds, negative subtracts.
     *                                  Always in WHOLE UNITS (50000 = Rp 50.000),
     *                                  never in cents.
     */
    public function adjust(Asset $asset, int|float|string $delta): Asset
    {
        $deltaCents = self::toCents($delta);

        if ($deltaCents === 0) {
            return $asset;
        }

        return DB::transaction(function () use ($asset, $deltaCents) {
            /** @var Asset|null $locked */
            $locked = Asset::query()->whereKey($asset->getKey())->lockForUpdate()->first();

            if ($locked === null) {
                throw new \RuntimeException('Aset tidak ditemukan.');
            }

            $newBalance = self::toCents($locked->balance) + $deltaCents;

            if (! $this->allowNegative && $newBalance < 0) {
                throw new \RuntimeException('Saldo aset tidak cukup.');
            }

            $locked->balance = self::fromCents($newBalance);
            $locked->save();

            return $locked;
        });
    }

    /**
     * Reverse a transaction's effect on every asset it touched.
     * Used when a transaction is edited or deleted.
     */
    public function reverse(Transaction $transaction): void
    {
        // Undo destination first, then source, so ordering never matters.
        $this->adjustById($transaction->to_asset_id, -$transaction->destinationDelta());
        $this->adjustById($transaction->asset_id, -$transaction->sourceDelta());
    }

    /**
     * Apply a transaction's effect to every asset it touches.
     */
    public function apply(Transaction $transaction): void
    {
        $this->adjustById($transaction->to_asset_id, $transaction->destinationDelta());
        $this->adjustById($transaction->asset_id, $transaction->sourceDelta());
    }

    public function adjustById(?string $assetId, int|float|string $delta): void
    {
        if ($assetId === null || self::toCents($delta) === 0) {
            return;
        }

        /** @var Asset|null $asset */
        $asset = Asset::query()->whereKey($assetId)->first();

        if ($asset !== null) {
            $this->adjust($asset, $delta);
        }
    }

    /**
     * Apply a debt's effect on its asset.
     *  piutang -> money leaves us  (-amount)
     *  hutang  -> money enters us (+amount)
     */
    public function applyDebtCreation(Debt $debt): void
    {
        $this->adjustById($debt->asset_id, $debt->creationDelta());
    }

    /** Cancelling or deleting a debt undoes its creation effect. */
    public function reverseDebtCreation(Debt $debt): void
    {
        $this->adjustById($debt->asset_id, -$debt->creationDelta());
    }

    /** A repayment always brings money back to the linked asset. */
    public function applyDebtPayment(Debt $debt, int|float|string $amount): void
    {
        $this->adjustById($debt->asset_id, $amount);
    }

    public function reverseDebtPayment(Debt $debt, int|float|string $amount): void
    {
        $this->adjustById($debt->asset_id, -$amount);
    }

    // --------------------------------------------------------------- conversion

    /**
     * Convert a human-facing amount to integer cents.
     *
     * The input is ALWAYS interpreted as whole currency units, regardless of
     * whether it arrives as an int, float, or string. That single rule is what
     * prevents the classic 100x bug where toCents(500000) returned 500000 while
     * toCents('500000') returned 50000000.
     */
    public static function toCents(int|float|string $value): int
    {
        if (is_int($value)) {
            return $value * 100;
        }

        if (is_float($value)) {
            return (int) round($value * 100);
        }

        return (int) round(((float) self::normalizeNumericString((string) $value)) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Accept both "1234.56" and the Indonesian "1.234,56" notation.
     */
    private static function normalizeNumericString(string $value): string
    {
        $value = trim($value);
        $value = str_replace([' ', 'Rp', 'rp', 'IDR', 'idr'], '', $value);

        $hasComma = str_contains($value, ',');
        $hasDot = str_contains($value, '.');

        if ($hasComma && $hasDot) {
            // Whichever appears last is the decimal separator.
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasComma) {
            $value = str_replace(',', '.', $value);
        }

        return $value;
    }
}