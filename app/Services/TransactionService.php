<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function __construct(private readonly BalanceService $balances) {}

    /**
     * Create a transaction and move the matching asset balances atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Transaction
    {
        $data = $this->normalize($data);

        return DB::transaction(function () use ($user, $data) {
            $this->assertAssetsBelongToUser($user, $data);

            $transaction = new Transaction;
            $transaction->user_id = $user->id;
            $transaction->fill($data);
            $transaction->save();

            $this->balances->apply($transaction);

            return $transaction->fresh(['category', 'asset', 'toAsset']);
        });
    }

    /**
     * Update a transaction: fully invert the old balance effect, then apply the
     * new one. Single transaction, so balances can never drift.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Transaction $transaction, array $data): Transaction
    {
        $data = $this->normalize($data);

        return DB::transaction(function () use ($transaction, $data) {
            $this->assertAssetsBelongToUser($transaction->user, $data);

            $this->balances->reverse($transaction);

            $transaction->fill($data);
            $transaction->save();

            $this->balances->apply($transaction);

            return $transaction->fresh(['category', 'asset', 'toAsset']);
        });
    }

    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $this->balances->reverse($transaction);
            $transaction->delete();
        });
    }

    /**
     * Save a batch from the multi-row entry form. All-or-nothing: one invalid
     * row rolls the entire batch back and reports which row failed.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<Transaction>
     */
    public function createMany(User $user, array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        return DB::transaction(function () use ($user, $rows) {
            $created = [];

            foreach ($rows as $index => $row) {
                try {
                    $created[] = $this->create($user, $row);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages([
                        "rows.{$index}" => collect($e->errors())->flatten()->first()
                            ?? 'Baris tidak valid.',
                    ]);
                }
            }

            return $created;
        });
    }
    /**
     * Coerce and validate raw request input into canonical values.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $type = $data['type'] ?? Transaction::TYPE_EXPENSE;

        if (! in_array($type, Transaction::types(), true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis transaksi tidak dikenali.',
            ]);
        }

        $amount = BalanceService::toCents($data['amount'] ?? 0);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal harus lebih dari nol.',
            ]);
        }

        $isTransfer = $type === Transaction::TYPE_TRANSFER;

        $sourceAssetId = $data['asset_id'] ?? null;
        $targetAssetId = $isTransfer ? ($data['to_asset_id'] ?? null) : null;

        if (blank($sourceAssetId)) {
            throw ValidationException::withMessages(['asset_id' => 'Aset wajib dipilih.']);
        }

        if ($isTransfer && blank($targetAssetId)) {
            throw ValidationException::withMessages([
                'to_asset_id' => 'Aset tujuan wajib dipilih untuk transfer.',
            ]);
        }

        if ($isTransfer && $sourceAssetId === $targetAssetId) {
            throw ValidationException::withMessages([
                'to_asset_id' => 'Aset tujuan harus berbeda dari aset asal.',
            ]);
        }

        // Transfers never carry a category (legacy behaviour, kept for parity).
        $categoryId = $isTransfer ? null : ($data['category_id'] ?? null);

        return [
            'type' => $type,
            'date' => $data['date'] ?? now()->toDateString(),
            'amount' => BalanceService::fromCents($amount),
            'category_id' => $categoryId,
            'asset_id' => $sourceAssetId,
            'to_asset_id' => $targetAssetId,
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
            'image_path' => $data['image_path'] ?? null,
        ];
    }

    /**
     * Guard against cross-tenant asset/category access (IDOR).
     *
     * @param  array<string, mixed>  $data
     */
    private function assertAssetsBelongToUser(User $user, array $data): void
    {
        $assetIds = array_values(array_filter([
            $data['asset_id'] ?? null,
            $data['to_asset_id'] ?? null,
        ]));

        $ownedAssets = Asset::query()
            ->where('user_id', $user->id)
            ->whereIn('id', $assetIds)
            ->pluck('id')
            ->all();

        if (count($ownedAssets) !== count(array_unique($assetIds))) {
            throw ValidationException::withMessages(['asset_id' => 'Aset tidak ditemukan.']);
        }

        $categoryId = $data['category_id'] ?? null;

        if ($categoryId !== null) {
            $category = Category::query()
                ->where('user_id', $user->id)
                ->whereKey($categoryId)
                ->first();

            if ($category === null) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori tidak ditemukan.',
                ]);
            }

            if (isset($data['type']) && $category->type !== $data['type']) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori itu tidak cocok dengan jenis transaksinya.',
                ]);
            }
        }
    }
}