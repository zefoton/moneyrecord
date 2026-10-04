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
     *  - "Uangmu Sekarang"   : balance of the selected assets
     *  - income / expense / net tiles
     *  - dual budget bars    : expense limit + income target
     *  - income-vs-expense bar chart + expense-by-category doughnut
     *  - asset cards + recent transactions
     */
    public function __invoke(Request $request): View
    {
        $user  = $request->user();
        $aset  = $user->selectedAssets();
        $bulan = $this->resolveMonth($request);

        $dari  = $bulan->startOfMonth();
        $sampai = $bulan->endOfMonth();

        $ringkasan = Statistik::ringkasan($user, $dari, $sampai, $aset);

        // Legacy thresholds: safe < 50 %, warning 50–85 %, danger >= 85 %.
        $anggaran = Statistik::progresBudget($ringkasan['expense'], $user->budgetSetting, isExpense: true);
        $target   = Statistik::progresBudget($ringkasan['income'], $user->budgetSetting, isExpense: false);

        $perKategori = Statistik::perKategori(
            $user, $dari, $sampai, $aset, Transaction::TYPE_EXPENSE
        );

        $transaksiTerbaru = Transaction::query()
            ->ownedBy($user->id)
            ->with(['category', 'asset', 'toAsset'])
            ->latest('date')
            ->latest('created_at')
            ->limit(8)
            ->get();

        $totalSaldo = Statistik::totalSaldo($aset);

        return view('pages.dashboard', [
            'bulan'            => $bulan,
            'pilihanBulan'     => Tanggal::pilihanBulan(12),
            'aset'             => $aset,
            'user'           => $user,
            'semuaAset'        => $user->assets,
            'totalSaldo'       => $totalSaldo,
            'ringkasan'        => $ringkasan,
            'anggaran'         => $anggaran,
            'target'           => $target,
            'perKategori'      => $perKategori,
            'transaksiTerbaru' => $transaksiTerbaru,
            'jumlahKategori'   => $perKategori->count(),
        ]);
    }

    /**
     * Session-persisted month filter, defaulting to the current month.
     */
    private function resolveMonth(Request $request): CarbonImmutable
    {
        $requested = $request->query('bulan') ?? session('dashboard_bulan');

        if ($request->query('bulan') !== null) {
            session(['dashboard_bulan' => $request->query('bulan')]);
        }

        if (is_string($requested) && preg_match('/^\d{4}-\d{2}$/', $requested)) {
            return CarbonImmutable::createFromFormat('Y-m-d', $requested.'-01')->startOfMonth();
        }

        return CarbonImmutable::now()->startOfMonth();
    }
}
