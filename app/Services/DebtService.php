<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DebtService
{
    public function __construct(private readonly BalanceService $balances) {}

    /**
     * Create a debt and move the linked asset balance immediately.
     *
     * piutang (receivable): asset.balance -= amount  — money lent out
     * hutang  (payable):    asset.balance += amount  — money borrowed
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Debt
    {
        $data = $this->normalize($user, $data);

        return DB::transaction(function () use ($user, $data) {
            $debt = new Debt;
            $debt->user_id = $user->id;
            $debt->fill($data);
            $debt->status = Debt::STATUS_UNPAID;
            $debt->paid_amount = 0;
            $debt->save();

            $this->balances->applyDebtCreation($debt);

            return $debt->fresh(['asset', 'contact']);
        });
    }

    /**
     * Update a debt. If the amount, type, or asset changed, the old balance
     * effect is inverted and the new one applied, so the asset stays truthful.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Debt $debt, array $data): Debt
    {
        return DB::transaction(function () use ($debt, $data) {
            if ($debt->status === Debt::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => 'Utang yang sudah dibatalkan tidak bisa diubah.',
                ]);
            }

            $data = $this->normalize($debt->user, $data, $debt);

            $affectsBalance = $data['amount'] !== $debt->amount
                || $data['asset_id'] !== $debt->asset_id
                || $data['type'] !== $debt->type;

            $paidCents = BalanceService::toCents($debt->paid_amount);

            if ($affectsBalance) {
                if ($paidCents > 0) {
                    $oldDir = $debt->type === Debt::TYPE_PIUTANG ? -1 : 1;
                    $this->balances->applyDebtPayment($debt, BalanceService::fromCents($oldDir * $paidCents));
                }
                $this->balances->reverseDebtCreation($debt);

                $debt->fill($data);
                $newAmountCents = BalanceService::toCents($debt->amount);
                $debt->status = match (true) {
                    $paidCents <= 0 => Debt::STATUS_UNPAID,
                    $paidCents >= $newAmountCents => Debt::STATUS_PAID,
                    default => Debt::STATUS_PARTIAL,
                };
                $debt->save();

                $this->balances->applyDebtCreation($debt);
                if ($paidCents > 0) {
                    $newDir = $debt->type === Debt::TYPE_PIUTANG ? 1 : -1;
                    $this->balances->applyDebtPayment($debt, BalanceService::fromCents($newDir * $paidCents));
                }
            } else {
                $debt->fill($data);
                $debt->save();
            }

            return $debt->fresh(['asset', 'contact']);
        });
    }

    /**
     * Record a repayment (partial or full).
     *
     * The money always flows back into the linked asset, so:
     *   - piutang paid  -> asset.balance += payment  (lent money returns)
     *   - hutang  paid  -> asset.balance -= payment  (borrowed money leaves)
     *
     * Status becomes 'partial' or 'paid' automatically.
     */
    public function recordPayment(Debt $debt, int|float|string $amount, string $paymentDate, ?string $method = null, ?string $notes = null): DebtPayment
    {
        $paymentCents = BalanceService::toCents($amount);

        if ($paymentCents <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus lebih dari nol.',
            ]);
        }

        return DB::transaction(function () use ($debt, $paymentCents, $paymentDate, $method, $notes) {
            if ($debt->isSettled()) {
                throw ValidationException::withMessages([
                    'amount' => 'Utang ini sudah lunas atau dibatalkan.',
                ]);
            }

            $remaining = BalanceService::toCents($debt->remaining());

            if ($paymentCents > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi sisa yang harus dibayar ('
                        . BalanceService::fromCents($remaining) . ').',
                ]);
            }

            $payment = new DebtPayment;
            $payment->debt_id = $debt->id;
            $payment->user_id = $debt->user_id;
            $payment->amount = BalanceService::fromCents($paymentCents);
            $payment->payment_date = $paymentDate;
            $payment->method = $method;
            $payment->notes = $notes;
            $payment->save();

            // Hutang: money leaves us. Piutang: money comes back.
            // adjust() takes WHOLE UNITS, so convert back from cents here.
            $direction = $debt->type === Debt::TYPE_PIUTANG ? 1 : -1;
            $targetAssetId = $debt->asset_id;
            if ($method && \App\Models\Asset::where('id', $method)->where('user_id', $debt->user_id)->exists()) {
                $targetAssetId = $method;
            }
            if ($targetAssetId) {
                $this->balances->adjustById($targetAssetId, BalanceService::fromCents($direction * $paymentCents));
            } else {
                $this->balances->applyDebtPayment(
                    $debt,
                    BalanceService::fromCents($direction * $paymentCents)
                );
            }

            $newPaid = BalanceService::toCents($debt->paid_amount) + $paymentCents;
            $debt->paid_amount = BalanceService::fromCents($newPaid);
            $debt->status = $newPaid >= BalanceService::toCents($debt->amount)
                ? Debt::STATUS_PAID
                : Debt::STATUS_PARTIAL;
            $debt->save();

            return $payment;
        });
    }
    /**
     * Delete a debt: revert its balance effect, but only the outstanding part.
     * Payments already recorded keep their own (already-reverted) effect.
     */
public function delete(Debt $debt): void
{
    DB::transaction(function () use ($debt) {
        if ($debt->status !== Debt::STATUS_CANCELLED) {
            // Reverse only what this debt still holds against the asset.
            $this->balances->reverseDebtCreation($debt);

            // Payments had moved the asset the other way; undo them too.
            $paidCents = BalanceService::toCents($debt->paid_amount);

            if ($paidCents > 0) {
                $direction = $debt->type === Debt::TYPE_PIUTANG ? -1 : 1;
                $this->balances->applyDebtPayment($debt, BalanceService::fromCents($direction * $paidCents));
            }
        }

        $debt->payments()->delete();
        $debt->delete();
    });
}

/**
 * Cancel a debt without deleting it: keeps history, reverts the balance.
 */
public function cancel(Debt $debt): void
{
    DB::transaction(function () use ($debt) {
        if ($debt->isSettled()) {
            throw ValidationException::withMessages([
                'status' => 'Utang yang sudah lunas tidak bisa dibatalkan.',
            ]);
        }

        $this->balances->reverseDebtCreation($debt);

        $paidCents = BalanceService::toCents($debt->paid_amount);
        if ($paidCents > 0) {
            $direction = $debt->type === Debt::TYPE_PIUTANG ? -1 : 1;
            $this->balances->applyDebtPayment($debt, BalanceService::fromCents($direction * $paidCents));
        }

        $debt->status = Debt::STATUS_CANCELLED;
        $debt->save();
    });
}

/**
 * Remove a single payment record and reverse its asset effect.
 */
public function deletePayment(DebtPayment $payment): void
{
    DB::transaction(function () use ($payment) {
        $debt = $payment->debt;

        if ($debt->status !== Debt::STATUS_CANCELLED) {
            $direction = $debt->type === Debt::TYPE_PIUTANG ? -1 : 1;
            $this->balances->applyDebtPayment(
                $debt,
                BalanceService::fromCents($direction * BalanceService::toCents($payment->amount))
            );
        }

        $newPaid = max(0, BalanceService::toCents($debt->paid_amount)
            - BalanceService::toCents($payment->amount));

        $debt->paid_amount = BalanceService::fromCents($newPaid);
        $debt->status = match (true) {
            $debt->status === Debt::STATUS_CANCELLED => Debt::STATUS_CANCELLED,
            $newPaid <= 0 => Debt::STATUS_UNPAID,
            default => Debt::STATUS_PARTIAL,
        };
        $debt->save();

        $payment->delete();
    });
}

/**
 * Coerce and validate raw debt input.
 *
 * @param  array<string, mixed>  $data
 * @return array<string, mixed>
 */
private function normalize(User $user, array $data, ?Debt $existing = null): array
{
    $type = $data['type'] ?? $existing?->type;

    if (! in_array($type, [Debt::TYPE_PIUTANG, Debt::TYPE_HUTANG], true)) {
        throw ValidationException::withMessages([
            'type' => 'Jenis harus Piutang atau Hutang.',
        ]);
    }

    $amountCents = BalanceService::toCents($data['amount'] ?? $existing?->amount ?? 0);

    if ($amountCents <= 0) {
        throw ValidationException::withMessages([
            'amount' => 'Nominal harus lebih dari nol.',
        ]);
    }

    // Payments already recorded lock the amount from shrinking below them.
    if ($existing !== null) {
        $paidCents = BalanceService::toCents($existing->paid_amount);

        if ($amountCents < $paidCents) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal tidak boleh lebih kecil dari total yang sudah dibayar ('
                    . BalanceService::fromCents($paidCents) . ').',
            ]);
        }
    }

    $assetId = $data['asset_id'] ?? $existing?->asset_id;

    $ownsAsset = \App\Models\Asset::query()
        ->where('user_id', $user->id)
        ->whereKey($assetId)
        ->exists();

    if (! $ownsAsset) {
        throw ValidationException::withMessages([
            'asset_id' => 'Aset tidak ditemukan.',
        ]);
    }

    $contactId = $data['contact_id'] ?? null;

    if ($contactId !== null) {
        $ownsContact = \App\Models\Contact::query()
            ->where('user_id', $user->id)
            ->whereKey($contactId)
            ->exists();

        if (! $ownsContact) {
            $contactId = null;   // silently drop rather than fail the save
        }
    }

    $dueDate = $data['due_date'] ?? null;

    return [
        'type' => $type,
        'name' => $data['name'] ?? $existing?->name,
        'amount' => BalanceService::fromCents($amountCents),
        'date' => $data['date'] ?? $existing?->date?->toDateString() ?? now()->toDateString(),
        'due_date' => $dueDate === '' ? null : $dueDate,
        'description' => $data['description'] ?? null,
        'asset_id' => $assetId,
        'contact_id' => $contactId,
    ];
}
}