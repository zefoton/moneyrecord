<?php

namespace App\Support;

use App\Models\Asset;
use App\Models\BudgetSetting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Aggregate queries powering the dashboard, history and analysis screens.
 *
 * Every method takes the user's asset selection so the numbers always match
 * what the sidebar shows as "Uangmu".
 */
final class Statistik
{
    /**
     * Income / expense totals over a period, restricted to chosen assets.
     *
     * @param  Collection<int, Asset>  $aset
     * @return array{income: float, expense: float, net: float}
     */
    public static function ringkasan(User $user, CarbonInterface $from, CarbonInterface $to, Collection $aset, ?string $categoryId = null): array
    {
        $assetIds = $aset->pluck('id')->all();

        if ($assetIds === []) {
            return ['income' => 0.0, 'expense' => 0.0, 'net' => 0.0];
        }

        $rows = Transaction::query()
            ->ownedBy($user->id)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->whereIn('transactions.asset_id', $assetIds)
            ->when($categoryId, fn ($q, $id) => $q->where('transactions.category_id', $id))
            ->whereIn('transactions.type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->selectRaw('transactions.type as type, SUM(transactions.amount) as total')
            ->groupBy('transactions.type')
            ->pluck('total', 'type');

        $income = (float) ($rows[Transaction::TYPE_INCOME] ?? 0);
        $expense = (float) ($rows[Transaction::TYPE_EXPENSE] ?? 0);

        return ['income' => $income, 'expense' => $expense, 'net' => $income - $expense];
    }

    /**
     * Expense or income split by category, biggest first.
     *
     * @param  Collection<int, Asset>  $aset
     * @return Collection<int, object>
     */
    public static function perKategori(User $user, CarbonInterface $from, CarbonInterface $to, Collection $aset, string $type, ?string $categoryId = null): Collection
    {
        $assetIds = $aset->pluck('id')->all();

        if ($assetIds === []) {
            return collect();
        }

        return Transaction::query()
            ->ownedBy($user->id)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->whereIn('transactions.asset_id', $assetIds)
            ->where('transactions.type', $type)
            ->whereNotNull('transactions.category_id')
            ->when($categoryId, fn ($q, $id) => $q->where('transactions.category_id', $id))
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw('categories.name as name, SUM(transactions.amount) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Total balance of the selected assets ("Uangmu Sekarang").
     *
     * @param  Collection<int, Asset>  $aset
     */
    public static function totalSaldo(Collection $aset): float
    {
        return round($aset->sum(fn (Asset $a) => (float) $a->balance), 2);
    }

    /**
     * Budget progress with the legacy thresholds preserved:
     *   < 50 %   safe
     *   50–85 %  warning
     *   >= 85 %  danger  (legacy UI turned red and bounced a badge here)
     *
     * @return array{percent: float, used: float, total: float, remaining: float, level: string}
     */
    public static function progresBudget(float $used, ?BudgetSetting $setting, bool $isExpense = true): array
    {
        $enabled = $isExpense
            ? (bool) ($setting?->expense_limit_enabled)
            : (bool) ($setting?->income_target_enabled);

        $total = $isExpense
            ? (float) ($setting?->expense_limit ?? 0)
            : (float) ($setting?->income_target ?? 0);

        if (! $enabled || $total <= 0) {
            return [
                'percent' => 0.0, 'used' => $used, 'total' => 0.0,
                'remaining' => 0.0, 'level' => 'none',
            ];
        }

        $percent = Money::percent($used, $total);

        return [
            'percent' => $percent,
            'used' => $used,
            'total' => $total,
            'remaining' => round($total - $used, 2),
            'level' => match (true) {
                $percent >= 85.0 => 'danger',
                $percent >= 50.0 => 'warning',
                default          => 'safe',
            },
        ];
    }

    /**
     * Financial-health score for the Analisis page (0..100).
     * Saving rate drives the score; actually saving adds a small bonus.
     */
    public static function skorKesehatan(float $income, float $expense, float $savings = 0.0): int
    {
        if ($income <= 0.0) {
            return 0;
        }

        $savingRate = ($income - $expense) / $income;
        $score = $savingRate * 100;

        if ($savings > 0) {
            $score += 5;
        }

        return (int) max(0, min(100, round($score)));
    }

    /**
     * Daily income/expense trend for the line charts.
     *
     * @param  Collection<int, Asset>  $aset
     * @return array{income: array<string, float>, expense: array<string, float>}
     */
    public static function trenHarian(User $user, CarbonInterface $from, CarbonInterface $to, Collection $aset, ?string $categoryId = null): array
    {
        $assetIds = $aset->pluck('id')->all();

        if ($assetIds === []) {
            return ['income' => [], 'expense' => []];
        }

        $rows = Transaction::query()
            ->ownedBy($user->id)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->whereIn('transactions.asset_id', $assetIds)
            ->when($categoryId, fn ($q, $id) => $q->where('transactions.category_id', $id))
            ->whereIn('transactions.type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->selectRaw('transactions.date as date, transactions.type as type, SUM(transactions.amount) as total')
            ->groupBy('transactions.date', 'transactions.type')
            ->get();

        $income = [];
        $expense = [];

        foreach ($rows as $row) {
            $key = substr((string) $row->date, 0, 10);

            if ($row->type === Transaction::TYPE_INCOME) {
                $income[$key] = (float) $row->total;
            } else {
                $expense[$key] = (float) $row->total;
            }
        }

        return ['income' => $income, 'expense' => $expense];
    }

    /**
     * Daily trend series for dashboard stat tile sparklines (one data point per day).
     *
     * @param  Collection<int, Asset>  $aset
     * @return array{saldo: list<float>, income: list<float>, expense: list<float>, net: list<float>}
     */
    public static function sparklineHarian(User $user, CarbonInterface $from, CarbonInterface $to, Collection $aset): array
    {
        $assetIds = $aset->pluck('id')->all();
        if ($assetIds === []) {
            return ['saldo' => [], 'income' => [], 'expense' => [], 'net' => []];
        }

        $daily = self::trenHarian($user, $from, $to, $aset);
        $incomeByDate = $daily['income'];
        $expenseByDate = $daily['expense'];

        $incomeSeries = [];
        $expenseSeries = [];
        $netSeries = [];
        $saldoSeries = [];

        $runningSaldo = self::totalSaldo($aset);
        $totalInc = (float) array_sum($incomeByDate);
        $totalExp = (float) array_sum($expenseByDate);
        $startingSaldo = max(0.0, $runningSaldo - ($totalInc - $totalExp));
        $cumulativeNet = 0.0;

        $cursor = $from->copy()->startOfDay();
        $endCursor = $to->isAfter(now()) ? now()->endOfDay() : $to->copy()->endOfDay();
        if ($cursor->isAfter($endCursor)) {
            $endCursor = $cursor->copy()->endOfDay();
        }

        while ($cursor->lte($endCursor)) {
            $dateStr = $cursor->toDateString();
            $inc = (float) ($incomeByDate[$dateStr] ?? 0.0);
            $exp = (float) ($expenseByDate[$dateStr] ?? 0.0);
            $diff = $inc - $exp;
            $cumulativeNet += $diff;

            $incomeSeries[] = $inc;
            $expenseSeries[] = $exp;
            $netSeries[] = $diff;
            $saldoSeries[] = max(0.0, $startingSaldo + $cumulativeNet);

            $cursor = $cursor->addDay();
        }

        return [
            'saldo'   => $saldoSeries,
            'income'  => $incomeSeries,
            'expense' => $expenseSeries,
            'net'     => $netSeries,
        ];
    }
}