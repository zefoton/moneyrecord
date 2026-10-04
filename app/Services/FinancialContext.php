<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Debt;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\Statistik;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds a compact, factual snapshot of a user's finances for the AI prompt.
 *
 * This is deliberately *read-only and aggregated*: the model never receives
 * raw transaction rows, account numbers, or personal identifiers, which keeps
 * the blast radius of a prompt-injection attempt small and avoids shipping
 * unnecessary personal data to a third party.
 */
class FinancialContext
{
    public function snapshot(User $user): string
    {
        $aset = $user->assets;
        $bulanIni = CarbonImmutable::now()->startOfMonth();
        $bulanLalu = $bulanIni->subMonth();

        $sekarang = Statistik::ringkasan($user, $bulanIni, $bulanIni->endOfMonth(), $aset);
        $sebelumnya = Statistik::ringkasan($user, $bulanLalu->startOfMonth(), $bulanLalu->endOfMonth(), $aset);

        $lines = [];

        $lines[] = '- Total saldo aset: '.Money::rupiah(Statistik::totalSaldo($aset));
        $lines[] = '- Jumlah aset: '.$aset->count();

        if ($aset->isNotEmpty()) {
            foreach ($aset->sortByDesc(fn (Asset $a) => (float) $a->balance)->take(8) as $item) {
                $lines[] = '  * '.$item->name.' ('.$item->type.'): '.Money::rupiah($item->balance);
            }
        }

        $lines[] = '';
        $lines[] = '- Bulan ini: pemasukan '.Money::rupiah($sekarang['income'])
            .', pengeluaran '.Money::rupiah($sekarang['expense'])
            .', selisih '.Money::rupiah($sekarang['net']);
        $lines[] = '- Bulan lalu: pemasukan '.Money::rupiah($sebelumnya['income'])
            .', pengeluaran '.Money::rupiah($sebelumnya['expense'])
            .', selisih '.Money::rupiah($sebelumnya['net']);

        // Top spending categories this month.
        $kategori = Statistik::perKategori(
            $user, $bulanIni, $bulanIni->endOfMonth(), $aset, Transaction::TYPE_EXPENSE
        );

        if ($kategori->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '- Kategori pengeluaran terbesar bulan ini:';
            foreach ($kategori->take(6) as $row) {
                $lines[] = '  * '.$row->name.': '.Money::rupiah((float) $row->total);
            }
        }

        // Outstanding debts / receivables.
        $belumLunas = Debt::query()
            ->ownedBy($user->id)
            ->outstanding()
            ->selectRaw('type, COALESCE(SUM(amount - paid_amount), 0) as sisa')
            ->groupBy('type')
            ->pluck('sisa', 'type');

        if ($belumLunas->isNotEmpty()) {
            $lines[] = '';
            if ($belumLunas->has('piutang')) {
                $lines[] = '- Total piutang belum tertagih: '.Money::rupiah((float) $belumLunas['piutang']);
            }
            if ($belumLunas->has('hutang')) {
                $lines[] = '- Total hutang belum dibayar: '.Money::rupiah((float) $belumLunas['hutang']);
            }
        }

        // Budget targets.
        $budget = $user->budgetSetting;
        if ($budget?->expense_limit_enabled) {
            $lines[] = '- Batasan pengeluaran bulanan: '.Money::rupiah((float) $budget->expense_limit);
        }
        if ($budget?->income_target_enabled) {
            $lines[] = '- Target pemasukan bulanan: '.Money::rupiah((float) $budget->income_target);
        }

        return implode("\n", $lines);
    }
}
