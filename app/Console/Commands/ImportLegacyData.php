<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\{Asset, BudgetSetting, Category, Transaction, User};
use App\Services\BalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Migrates the legacy (pre-Laravel) database into the UUID v7 schema.
 *
 * Balance handling is the delicate part. The legacy `assets.balance` column is
 * a running total that already includes every transaction plus whatever opening
 * balance the user typed in. Importing transactions and also copying that
 * balance would double count.
 *
 * So for each asset we compute:
 *     opening = legacy_balance - (net effect of all legacy transactions)
 * and store `opening` as a synthetic "income" transaction dated before the
 * earliest real transaction. The resulting running balance therefore equals the
 * legacy balance exactly, while the ledger stays complete and auditable.
 *
 * Usage:
 *   php artisan moneyrecord:import-legacy --dry-run
 *   php artisan moneyrecord:import-legacy --users=4,12,13
 *   php artisan moneyrecord:import-legacy
 */
class ImportLegacyData extends Command
{
    protected $signature = 'moneyrecord:import-legacy
        {--dry-run : Report what would happen without writing anything}
        {--users= : Comma-separated legacy user ids to import (default: all)}
        {--replace : Delete existing target rows for the selected users first}';

    protected $description = 'Import data from the legacy (INT id) database into the UUID v7 schema';

    /** legacy id => new uuid, per table */
    private array $userMap = [];
    private array $assetMap = [];
    private array $categoryMap = [];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $legacy = DB::connection('legacy');

        $counts = $legacy->table('users')->count();

        if ($counts === 0) {
            $this->components->error('Legacy database is empty — nothing to import.');

            return self::FAILURE;
        }

        $userIds = $this->resolveUserIds($legacy);

        $this->components->info('Legacy rows found: '
            .$counts.' users, '
            .$legacy->table('assets')->count().' assets, '
            .$legacy->table('categories')->count().' categories, '
            .$legacy->table('transactions')->count().' transactions');
        $this->newLine();
        $this->components->info('Importing '.count($userIds).' user(s)'.($dryRun ? ' (DRY RUN)' : '').'…');
        $this->newLine();

        if ($dryRun) {
            return $this->runDryReport($legacy, $userIds);
        }

        return $this->runImport($legacy, $userIds);
    }

    /** @return list<int> */
    private function resolveUserIds($legacy): array
    {
        $filter = $this->option('users');

        if (filled($filter)) {
            return array_map('intval', explode(',', $filter));
        }

        return $legacy->table('users')->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all();
    }

    // ------------------------------------------------------------------ dry run

    private function runDryReport($legacy, array $userIds): int
    {
        $rows = $this->buildReport($legacy, $userIds);

        $this->table(['Metric', 'Value'], $rows);

        $this->newLine();
        $this->components->warn('Dry run — nothing was written.');

        return self::SUCCESS;
    }

    /** @return list<array{0: string, 1: string}> */
    private function buildReport($legacy, array $userIds): array
    {
        $assetIds = $legacy->table('assets')->whereIn('user_id', $userIds)->pluck('id');
        $categoryIds = $legacy->table('categories')->whereIn('user_id', $userIds)->pluck('id');
        $trx = $legacy->table('transactions')->whereIn('user_id', $userIds);

        return [
            ['Users', (string) count($userIds)],
            ['Assets', (string) $assetIds->count()],
            ['Categories', (string) $categoryIds->count()],
            ['Transactions', (string) $trx->count()],
            ['Duplicate category names (will be renamed)',
                (string) $this->countDuplicateCategories($legacy, $userIds)],
            ['Transactions with a missing asset (will be skipped)',
                (string) $legacy->table('transactions')
                    ->whereIn('user_id', $userIds)
                    ->whereNotIn('asset_id', $assetIds)
                    ->count()],
            ['Orphan categories (no transactions)', (string) $this->countOrphanCategories($legacy, $categoryIds)],
            ['Zero-balance assets', (string) $legacy->table('assets')
                ->whereIn('user_id', $userIds)->where('balance', 0)->count()],
        ];
    }

    private function countDuplicateCategories($legacy, array $userIds): int
    {
        $dupes = 0;

        $groups = $legacy->table('categories')
            ->whereIn('user_id', $userIds)
            ->select('user_id', 'type', 'name', DB::raw('COUNT(*) as c'))
            ->groupBy('user_id', 'type', 'name')
            ->having('c', '>', 1)
            ->get();

        foreach ($groups as $g) {
            $dupes += $g->c - 1;
        }

        return $dupes;
    }

    private function countOrphanCategories($legacy, $categoryIds): int
    {
        return $legacy->table('categories')
            ->whereIn('id', $categoryIds)
            ->whereNotIn('id', $legacy->table('transactions')->select('category_id')->whereNotNull('category_id'))
            ->count();
    }

    // ------------------------------------------------------------------- import

    private function runImport($legacy, array $userIds): int
    {
        $stats = ['users' => 0, 'assets' => 0, 'categories' => 0, 'transactions' => 0, 'openings' => 0, 'skipped' => 0];
        $bar = $this->output->createProgressBar(count($userIds));
        $bar->start();

        foreach ($userIds as $legacyUserId) {
            DB::transaction(function () use ($legacy, $legacyUserId, &$stats) {
                $this->importUser($legacy, $legacyUserId, $stats);
            });

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->components->info('Import finished:');
        foreach ($stats as $key => $value) {
            $this->components->twoColumnDetail($key, (string) $value);
        }

        $this->newLine();
        $this->verifyBalances($legacy, $userIds);

        return self::SUCCESS;
    }

    private function importUser($legacy, int $legacyUserId, array &$stats): void
    {
        $legacyUser = $legacy->table('users')->where('id', $legacyUserId)->first();

        if (! $legacyUser) {
            $stats['skipped']++;

            return;
        }

        // Re-running must not create duplicates.
        $existing = User::where('email', mb_strtolower($legacyUser->email))->first();

        if ($existing && ! $this->option('replace')) {
            $stats['skipped']++;

            return;
        }

        $user = $existing ?? new User;
        $user->nama_lengkap = $legacyUser->nama_lengkap;
        $user->username = $legacyUser->username;
        $user->email = mb_strtolower($legacyUser->email);
        $user->no_tlpn = $legacyUser->no_tlpn ?: null;
        // The legacy column already holds a bcrypt hash; keep it so existing
        // passwords keep working. Never re-hash a hash.
        $user->password = $legacyUser->password;
        $user->created_at = $legacyUser->created_at;
        $user->save();

        $this->userMap[$legacyUserId] = $user->id;
        $stats['users']++;

        if ($existing && $this->option('replace')) {
            $this->purgeUser($user);
        }

        $this->importAssets($legacy, $legacyUserId, $user, $stats);
        $this->importCategories($legacy, $legacyUserId, $user, $stats);
        $this->importBudget($legacy, $legacyUserId, $user);
        $this->importTransactions($legacy, $legacyUserId, $user, $stats);
    }

    private function purgeUser(User $user): void
    {
        $user->transactions()->delete();
        $user->assets()->delete();
        $user->categories()->delete();
        $user->budgetSetting?->delete();
        $user->debts()->delete();
        $user->contacts()->delete();

        $this->assetMap = array_intersect_key($this->assetMap, array_flip(array_keys($this->assetMap)));
    }

    private function importAssets($legacy, int $legacyUserId, User $user, array &$stats): void
    {
        $assets = $legacy->table('assets')->where('user_id', $legacyUserId)->orderBy('display_order')->get();

        foreach ($assets as $a) {
            $asset = new Asset;
            $asset->user_id = $user->id;
            $asset->name = $a->name;
            $asset->balance = 0;   // rebuilt by the opening-balance transaction
            $asset->type = $this->validAssetType($a->type);
            $asset->display_order = (int) ($a->display_order ?: 0);
            $asset->created_at = $a->created_at;
            $asset->save();

            $this->assetMap[$a->id] = $asset->id;
            $stats['assets']++;
        }
    }

    private function validAssetType(?string $type): string
    {
        return in_array($type, ['cash', 'bank', 'investment', 'other'], true) ? $type : 'cash';
    }

    private function importCategories($legacy, int $legacyUserId, User $user, array &$stats): void
    {
        $categories = $legacy->table('categories')
            ->where('user_id', $legacyUserId)
            ->orderBy('type')->orderBy('display_order')
            ->get();

        $used = [];

        foreach ($categories as $c) {
            $type = in_array($c->type, ['income', 'expense'], true) ? $c->type : 'expense';
            $name = $c->name;

            // The new schema enforces unique(user_id, name, type); legacy data
            // has duplicates because there was no such constraint.
            $key = mb_strtolower($type.'|'.$name);

            while (isset($used[$key])) {
                $name .= ' (lama)';
                $key = mb_strtolower($type.'|'.$name);
            }

            $used[$key] = true;

            $category = new Category;
            $category->user_id = $user->id;
            $category->name = $name;
            $category->type = $type;
            $category->display_order = (int) ($c->display_order ?: 0);
            $category->created_at = $c->created_at;
            $category->save();

            $this->categoryMap[$c->id] = $category->id;
            $stats['categories']++;
        }
    }

    private function importBudget($legacy, int $legacyUserId, User $user): void
    {
        $b = $legacy->table('user_budget_settings')->where('user_id', $legacyUserId)->first();

        if (! $b) {
            return;
        }

        BudgetSetting::updateOrCreate(
            ['user_id' => $user->id],
            [
                'expense_limit_enabled' => (bool) $b->expense_limit_enabled,
                'expense_limit' => (float) $b->expense_limit,
                'income_target_enabled' => (bool) $b->income_target_enabled,
                'income_target' => (float) $b->income_target,
            ]
        );
    }

    private function importTransactions($legacy, int $legacyUserId, User $user, array &$stats): void
    {
        $rows = $legacy->table('transactions')
            ->where('user_id', $legacyUserId)
            ->orderBy('date')->orderBy('id')
            ->get();

        $netPerAsset = [];
        $earliestPerAsset = [];
        $pending = [];

        foreach ($rows as $t) {
            $assetId = $this->assetMap[$t->asset_id] ?? null;

            if ($assetId === null) {
                $stats['skipped']++;   // asset deleted in legacy before the dump

                continue;
            }

            $toAssetId = $t->to_asset_id !== null
                ? ($this->assetMap[$t->to_asset_id] ?? null)
                : null;

            $type = in_array($t->type, ['income', 'expense', 'transfer'], true) ? $t->type : 'expense';
            $amount = BalanceService::toCents($t->amount);

            if ($amount <= 0) {
                $stats['skipped']++;

                continue;
            }

            $sourceDelta = $type === 'income' ? $amount : -$amount;
            $destDelta = ($type === 'transfer' && $toAssetId !== null) ? $amount : 0;

            $netPerAsset[$assetId] = ($netPerAsset[$assetId] ?? 0) + $sourceDelta;
            if ($destDelta !== 0) {
                $netPerAsset[$toAssetId] = ($netPerAsset[$toAssetId] ?? 0) + $destDelta;
            }

            $date = CarbonImmutable::parse($t->date)->toDateString();
            $earliestPerAsset[$assetId] = min($earliestPerAsset[$assetId] ?? $date, $date);
            if ($toAssetId !== null) {
                $earliestPerAsset[$toAssetId] = min($earliestPerAsset[$toAssetId] ?? $date, $date);
            }

            $pending[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => $type,
                'date' => $date,
                'amount' => BalanceService::fromCents($amount),
                'category_id' => $t->category_id !== null ? ($this->categoryMap[$t->category_id] ?? null) : null,
                'asset_id' => $assetId,
                'to_asset_id' => $toAssetId,
                'description' => $t->description,
                'notes' => $t->notes,
                'image_path' => null,
                'created_at' => $t->created_at,
                'updated_at' => $t->updated_at ?: $t->created_at,
            ];
        }

        $this->insertOpeningBalances($legacy, $legacyUserId, $user, $netPerAsset, $earliestPerAsset, $stats);

        if ($pending !== []) {
            // Bulk insert: one round trip instead of ~3000 inserts.
            foreach (array_chunk($pending, 500) as $chunk) {
                DB::table('transactions')->insert($chunk);
            }
            $stats['transactions'] += count($pending);
        }

        // The bulk insert bypasses model events, so balances are recomputed
        // explicitly rather than accumulated row by row.
        $this->recomputeAssetBalances(array_values(array_unique($this->assetMap)));
    }

    /**
     * Recompute `assets.balance` from the transaction ledger.
     *
     *   balance(asset) = Σ income(+) + expense(−) + transfer-out(−)   [source side]
     *                  + Σ transfer-in(+)                            [destination side]
     *
     * Computed in SQL so it stays exact and fast regardless of row count.
     *
     * @param  list<string>  $assetIds
     */
    private function recomputeAssetBalances(array $assetIds): void
    {
        if ($assetIds === []) {
            return;
        }

        foreach (array_chunk($assetIds, 400) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));

            DB::update(
                "UPDATE assets a
                 SET a.balance = COALESCE((
                     SELECT SUM(
                         CASE t.type
                             WHEN 'income'  THEN  t.amount
                             WHEN 'expense' THEN -t.amount
                             ELSE                 -t.amount   -- transfer leaves the source
                         END
                     )
                     FROM transactions t
                     WHERE t.asset_id = a.id
                 ), 0) + COALESCE((
                     SELECT SUM(t.amount)
                     FROM transactions t
                     WHERE t.to_asset_id = a.id AND t.type = 'transfer'
                 ), 0)
                 WHERE a.id IN ($in)",
                $chunk
            );
        }
    }

    /**
     * Insert the difference between the legacy closing balance and the net
     * effect of the imported transactions, so the final balance matches legacy.
     */
    private function insertOpeningBalances(
        $legacy,
        int $legacyUserId,
        User $user,
        array $netPerAsset,
        array $earliestPerAsset,
        array &$stats
    ): void {
        $legacyAssets = $legacy->table('assets')->where('user_id', $legacyUserId)->get();
        $rows = [];

        foreach ($legacyAssets as $a) {
            $assetId = $this->assetMap[$a->id] ?? null;

            if ($assetId === null) {
                continue;
            }

            $closing = BalanceService::toCents($a->balance);
            $opening = $closing - ($netPerAsset[$assetId] ?? 0);

            if ($opening === 0) {
                continue;   // the transactions fully explain the balance
            }

            $date = $earliestPerAsset[$assetId] ?? now()->toDateString();

            $rows[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => $opening > 0 ? 'income' : 'expense',
                'date' => CarbonImmutable::parse($date)->subDay()->toDateString(),
                'amount' => BalanceService::fromCents(abs($opening)),
                'category_id' => null,
                'asset_id' => $assetId,
                'to_asset_id' => null,
                'description' => 'Saldo awal (migrasi dari aplikasi lama)',
                'notes' => null,
                'image_path' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $stats['openings']++;
        }

        if ($rows !== []) {
            DB::table('transactions')->insert($rows);
        }
    }

    // -------------------------------------------------------------- verification

    private function verifyBalances($legacy, array $userIds): void
    {
        $this->components->info('Balance verification (legacy vs imported):');

        $mismatch = 0;
        $checked = 0;

        foreach ($legacy->table('assets')->whereIn('user_id', $userIds)->get() as $a) {
            $newId = $this->assetMap[$a->id] ?? null;

            if ($newId === null) {
                continue;
            }

            $checked++;
            $expected = BalanceService::toCents($a->balance);
            $actual = BalanceService::toCents(Asset::whereKey($newId)->value('balance'));

            if ($expected !== $actual) {
                $mismatch++;
                $this->components->twoColumnDetail(
                    "  {$a->name}",
                    'legacy '.BalanceService::fromCents($expected)
                    .' vs baru '.BalanceService::fromCents($actual)
                );
            }
        }

        if ($mismatch === 0) {
            $this->components->twoColumnDetail('  checked', $checked.' assets');
            $this->components->info('  Semua saldo cocok ✅');
        } else {
            $this->components->error("  {$mismatch} dari {$checked} aset tidak cocok.");
        }
    }
}
