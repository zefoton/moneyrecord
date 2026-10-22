<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Statistik;
use App\Support\Tanggal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalisisController extends Controller
{
    /**
     * Analysis with the legacy period system:
     *   monthly | weekly (Monday..Sunday) | custom
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $filter = $request->validate([
            'periode'  => ['nullable', 'in:monthly,weekly,custom'],
            'from'     => ['nullable', 'date'],
            'to'       => ['nullable', 'date'],
            'asset_id' => ['nullable', 'uuid'],
            'kategori' => ['nullable', 'uuid'],
        ]);

        [$from, $to] = $this->resolvePeriod($filter);

        $semuaAset = $user->assets;
        $aset = $filter['asset_id'] ?? null
            ? $semuaAset->where('id', $filter['asset_id'])->values()
            : $user->selectedAssets();

        $kategoriId = $filter['kategori'] ?? null;

        $ringkasan = Statistik::ringkasan($user, $from, $to, $aset, $kategoriId);

        $perKategoriExpense = Statistik::perKategori($user, $from, $to, $aset, Transaction::TYPE_EXPENSE, $kategoriId);
        $perKategoriIncome  = Statistik::perKategori($user, $from, $to, $aset, Transaction::TYPE_INCOME, $kategoriId);

        $tren = Statistik::trenHarian($user, $from, $to, $aset, $kategoriId);

        $jumlahHari = max(1, (int) $from->startOfDay()->diffInDays($to->startOfDay()) + 1);
        $rataPerHari = $jumlahHari > 0 ? $ringkasan['expense'] / $jumlahHari : 0.0;

        $skor = Statistik::skorKesehatan(
            $ringkasan['income'],
            $ringkasan['expense'],
            max(0.0, $ringkasan['net'])
        );

        // Comparison: same-length window immediately before this one.
        $panjang = $jumlahHari;
        $sebelumnya = Statistik::ringkasan(
            $user,
            $from->subDays($panjang),
            $from->subDay(),
            $aset,
            $kategoriId
        );

        // Historical 12-Month Trends (income, expense, and comparison)
        $now = CarbonImmutable::now();
        $start12MonthsAgo = $now->subMonths(11)->startOfMonth();

        $historyTransactions = Transaction::query()
            ->ownedBy($user->id)
            ->where('date', '>=', $start12MonthsAgo->toDateString())
            ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->get(['date', 'type', 'amount', 'asset_id']);

        $monthlyData = [];
        for ($m = 11; $m >= 0; $m--) {
            $monthCursor = $now->subMonths($m);
            $ym = $monthCursor->format('Y-m');
            $monthlyData[$ym] = [
                'label'   => Tanggal::pendek($monthCursor->startOfMonth()),
                'income'  => 0.0,
                'expense' => 0.0,
            ];
        }

        foreach ($historyTransactions as $ht) {
            $ym = substr((string) $ht->date, 0, 7);
            if (isset($monthlyData[$ym])) {
                if ($ht->type === Transaction::TYPE_INCOME) {
                    $monthlyData[$ym]['income'] += (float) $ht->amount;
                } else {
                    $monthlyData[$ym]['expense'] += (float) $ht->amount;
                }
            }
        }

        $chartPemasukanBulanan = [];
        $chartPengeluaranBulanan = [];
        $chartPerbandinganBulanan = [];
        $chartNetBulanan = [];

        foreach ($monthlyData as $ym => $d) {
            $inc = (int) round($d['income']);
            $exp = (int) round($d['expense']);
            $net = $inc - $exp;

            $chartPemasukanBulanan[] = ['label' => $d['label'], 'value' => $inc];
            $chartPengeluaranBulanan[] = ['label' => $d['label'], 'value' => $exp];
            $chartPerbandinganBulanan[] = [
                'label'   => $d['label'],
                'income'  => $inc,
                'expense' => $exp,
                'value'   => max($inc, $exp),
            ];
            $chartNetBulanan[] = [
                'label'   => $d['label'],
                'value'   => $net >= 0 ? $net : 0,
                'raw_net' => $net,
            ];
        }

        // Daily trend data points for chart
        $chartTrenHarian = [];
        $daysCount = $from->diffInDays($to) + 1;
        $maxPoints = min(31, $daysCount);
        for ($d = 0; $d < $maxPoints; $d++) {
            $curDate = $from->copy()->addDays($d)->toDateString();
            $inc = (int) round($tren['income'][$curDate] ?? 0);
            $exp = (int) round($tren['expense'][$curDate] ?? 0);
            $chartTrenHarian[] = [
                'label'   => Tanggal::pendek($from->copy()->addDays($d)),
                'value'   => $exp > 0 ? $exp : ($inc > 0 ? $inc : 0),
                'income'  => $inc,
                'expense' => $exp,
            ];
        }

        // Wealth / Balance distribution per asset
        $saldoPerAset = $semuaAset->map(fn ($a) => [
            'label'   => $a->name,
            'value'   => (int) max(0, round($a->balance)),
            'balance' => (float) $a->balance,
            'type'    => $a->type,
        ])->sortByDesc('value')->values();

        // Transaction breakdown by asset for the selected period
        $periodTrxByAsset = Transaction::query()
            ->ownedBy($user->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->get(['asset_id', 'type', 'amount']);

        $pengeluaranPerAset = $semuaAset->map(function ($a) use ($periodTrxByAsset) {
            $sum = (float) $periodTrxByAsset->where('asset_id', $a->id)->where('type', Transaction::TYPE_EXPENSE)->sum('amount');
            return [
                'label' => $a->name,
                'value' => (int) round($sum),
            ];
        })->filter(fn ($r) => $r['value'] > 0)->sortByDesc('value')->values();

        $pemasukanPerAset = $semuaAset->map(function ($a) use ($periodTrxByAsset) {
            $sum = (float) $periodTrxByAsset->where('asset_id', $a->id)->where('type', Transaction::TYPE_INCOME)->sum('amount');
            return [
                'label' => $a->name,
                'value' => (int) round($sum),
            ];
        })->filter(fn ($r) => $r['value'] > 0)->sortByDesc('value')->values();

        return view('pages.analisis', [
            'filter'                   => $filter,
            'from'                     => $from,
            'to'                       => $to,
            'aset'                     => $aset,
            'semuaAset'                => $semuaAset,
            'kategori'                 => $user->categories,
            'ringkasan'                => $ringkasan,
            'sebelumnya'               => $sebelumnya,
            'perKategoriExpense'       => $perKategoriExpense,
            'perKategoriIncome'        => $perKategoriIncome,
            'tren'                     => $tren,
            'chartTrenHarian'          => $chartTrenHarian,
            'chartPemasukanBulanan'    => $chartPemasukanBulanan,
            'chartPengeluaranBulanan'  => $chartPengeluaranBulanan,
            'chartPerbandinganBulanan' => $chartPerbandinganBulanan,
            'chartNetBulanan'          => $chartNetBulanan,
            'saldoPerAset'             => $saldoPerAset,
            'pengeluaranPerAset'       => $pengeluaranPerAset,
            'pemasukanPerAset'         => $pemasukanPerAset,
            'rataPerHari'              => $rataPerHari,
            'jumlahHari'               => $jumlahHari,
            'skor'                     => $skor,
            'totalSaldo'               => Statistik::totalSaldo($semuaAset),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolvePeriod(array $filter): array
    {
        $period = $filter['periode'] ?? 'monthly';

        if ($period === 'custom') {
            $from = CarbonImmutable::parse($filter['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
            $to   = CarbonImmutable::parse($filter['to'] ?? now()->toDateString())->endOfDay();

            return $from->greaterThan($to)
                ? [$to->startOfDay(), $from->endOfDay()]
                : [$from, $to];
        }

        $now = CarbonImmutable::now();

        if ($period === 'weekly') {
            // Legacy: Monday to Sunday.
            $monday = $now->startOfWeek(CarbonImmutable::MONDAY);

            return [$monday, $monday->addDays(6)->endOfDay()];
        }

        return [$now->startOfMonth(), $now->endOfMonth()];
    }
}
