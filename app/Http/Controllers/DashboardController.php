<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Statistik;
use App\Support\Tanggal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard with:
     *  - "Uangmu Sekarang"   : balance of selected assets
     *  - income / expense / net tiles: across ALL assets
     *  - date range custom filter
     *  - full-width cashflow trend chart + category doughnut
     *  - asset cards + recent transactions
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $semuaAset = $user->assets;
        $asetTerpilih = $user->selectedAssets();

        // 1. Resolve date range (custom from/to or month filter)
        [$dari, $sampai, $bulan, $labelPeriode] = $this->resolveDateRange($request);

        // 2. "Uangmu Sekarang" respects asset picker; Income/Expense/Net/Charts include ALL assets
        $totalSaldo = Statistik::totalSaldo($asetTerpilih);
        $ringkasan = Statistik::ringkasan($user, $dari, $sampai, $semuaAset);

        // 3. Budget bars
        $anggaran = Statistik::progresBudget($ringkasan['expense'], $user->budgetSetting, isExpense: true);
        $target   = Statistik::progresBudget($ringkasan['income'], $user->budgetSetting, isExpense: false);

        // 4. Category breakdown across all assets
        $perKategori = Statistik::perKategori(
            $user, $dari, $sampai, $semuaAset, Transaction::TYPE_EXPENSE
        );

        // 5. Recent transactions (5 latest transactions)
        $transaksiTerbaru = Transaction::query()
            ->ownedBy($user->id)
            ->with(['category', 'asset', 'toAsset'])
            ->latest('date')
            ->latest('created_at')
            ->limit(5)
            ->get();

        // Top 5 assets by balance
        $topAset = $semuaAset->sortByDesc('balance')->take(5)->values();

        // 6. Sparklines & Daily Cashflow
        $sparklinesAll = Statistik::sparklineHarian($user, $dari, $sampai, $semuaAset);
        $sparklinesSelected = Statistik::sparklineHarian($user, $dari, $sampai, $asetTerpilih);

        $sparklines = [
            'saldo'   => $sparklinesSelected['saldo'] ?: $sparklinesAll['saldo'],
            'income'  => $sparklinesAll['income'],
            'expense' => $sparklinesAll['expense'],
            'net'     => $sparklinesAll['net'],
        ];

        $trenHarian = Statistik::trenHarian($user, $dari, $sampai, $semuaAset);
        $chartArusKas = [];
        $daysCount = $dari->diffInDays($sampai) + 1;
        $maxPoints = min(31, $daysCount);

        for ($d = 0; $d < $maxPoints; $d++) {
            $curDate = $dari->copy()->addDays($d)->toDateString();
            $inc = (int) ($trenHarian['income'][$curDate] ?? 0);
            $exp = (int) ($trenHarian['expense'][$curDate] ?? 0);
            $chartArusKas[] = [
                'label' => Tanggal::pendek($dari->copy()->addDays($d)),
                'value' => $exp > 0 ? $exp : ($inc > 0 ? $inc : 0),
                'income' => $inc,
                'expense' => $exp,
            ];
        }

        // 7. Outstanding Hutang & Piutang (Debts & Receivables)
        $outstandingDebts = \App\Models\Debt::query()
            ->ownedBy($user->id)
            ->outstanding()
            ->with('contact')
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->get();

        $piutangList = $outstandingDebts->where('type', \App\Models\Debt::TYPE_PIUTANG)->values();
        $hutangList  = $outstandingDebts->where('type', \App\Models\Debt::TYPE_HUTANG)->values();

        $totalPiutang = (float) $piutangList->sum(fn ($d) => (float) $d->remaining());
        $totalHutang  = (float) $hutangList->sum(fn ($d) => (float) $d->remaining());

        return view('pages.dashboard', [
            'bulan'            => $bulan,
            'dari'             => $dari,
            'sampai'           => $sampai,
            'labelPeriode'     => $labelPeriode,
            'pilihanBulan'     => Tanggal::pilihanBulan(12),
            'aset'             => $asetTerpilih,
            'topAset'          => $topAset,
            'user'             => $user,
            'semuaAset'        => $semuaAset,
            'totalSaldo'       => $totalSaldo,
            'ringkasan'        => $ringkasan,
            'anggaran'         => $anggaran,
            'target'           => $target,
            'perKategori'      => $perKategori,
            'transaksiTerbaru' => $transaksiTerbaru,
            'jumlahKategori'   => $perKategori->count(),
            'sparklines'       => $sparklines,
            'chartArusKas'     => $chartArusKas,
            'piutangList'      => $piutangList,
            'hutangList'       => $hutangList,
            'totalPiutang'     => $totalPiutang,
            'totalHutang'      => $totalHutang,
        ]);
    }

    /**
     * Resolve date range (custom from & to or month).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable, 3: string}
     */
    private function resolveDateRange(Request $request): array
    {
        $fromReq = $request->query('from');
        $toReq = $request->query('to');

        if (is_string($fromReq) && is_string($toReq) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromReq) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toReq)) {
            $dari = CarbonImmutable::parse($fromReq)->startOfDay();
            $sampai = CarbonImmutable::parse($toReq)->endOfDay();
            if ($dari->gt($sampai)) {
                [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
            }
            $bulan = $dari->startOfMonth();
            $label = Tanggal::pendek($dari) . ' – ' . Tanggal::pendek($sampai);

            return [$dari, $sampai, $bulan, $label];
        }

        $bulanReq = $request->query('bulan') ?? session('dashboard_bulan');
        if (is_string($bulanReq) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulanReq)) {
            if ($request->query('bulan') !== null) {
                session(['dashboard_bulan' => $bulanReq]);
            }
            $bulan = CarbonImmutable::createFromFormat('Y-m-d', $bulanReq . '-01')->startOfMonth();
        } else {
            $bulan = CarbonImmutable::now()->startOfMonth();
        }

        $dari = $bulan->startOfMonth();
        $sampai = $bulan->endOfMonth();
        $label = Tanggal::bulan($bulan);

        return [$dari, $sampai, $bulan, $label];
    }
}
