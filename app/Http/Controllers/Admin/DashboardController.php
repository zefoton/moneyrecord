<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Models\Article;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Debt;
use App\Models\TelegramSetting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Platform-wide analytics for staff.
 *
 * Aggregates only — staff never see another user's raw transaction rows, which
 * they have no need for and which would be a privacy problem.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $now = CarbonImmutable::now();
        $bulanIni = $now->startOfMonth();
        $bulanLalu = $bulanIni->subMonth();

        return view('admin.dashboard', [
            'statistik' => [
                'totalUser'     => User::count(),
                'userAktif'     => User::where('is_suspended', false)->count(),
                'userDitunda'   => User::where('is_suspended', true)->count(),
                'totalAdmin'    => User::whereIn('role', ['admin', 'superadmin'])->count(),
                'transaksi'     => Transaction::count(),
                'transaksiBulan' => $this->countBetween($bulanIni),
                'transaksiBulanLalu' => $this->countBetween($bulanLalu),
                'aset'          => Asset::count(),
                'kategori'      => Category::count(),
                'debtAktif'     => Debt::outstanding()->count(),
                'debtLewatTempo' => Debt::outstanding()->whereNotNull('due_date')
                    ->whereDate('due_date', '<', $now->toDateString())->count(),
                'artikel'       => Article::count(),
                'artikelDraft'  => Article::where('is_published', false)->count(),
                'aiAktif'       => AiSetting::where('enabled', true)->count(),
                'telegramAktif' => TelegramSetting::where('enabled', true)->count(),
            ],

            'trenUser'        => $this->trenHarian(
                User::where('created_at', '>=', $now->subDays(29)->startOfDay())
                    ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd'),
                $now
            ),
            'trenTransaksi'   => $this->trenHarian(
                Transaction::where('date', '>=', $now->subDays(29)->toDateString())
                    ->selectRaw('date as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd'),
                $now
            ),
            'topUser'         => $this->topUser($bulanIni),
            'distribusiRole'  => User::selectRaw('role, COUNT(*) as jumlah')->groupBy('role')->pluck('jumlah', 'role'),
            'userTerbaru'     => User::orderByDesc('created_at')->limit(8)->get(),
            'trxTerbaru'      => Transaction::with(['user', 'asset', 'category'])
                ->orderByDesc('created_at')->limit(10)->get(),
        ]);
    }

    private function countBetween(CarbonImmutable $month): int
    {
        return Transaction::whereBetween('date', [
            $month->toDateString(),
            $month->endOfMonth()->toDateString(),
        ])->count();
    }

    /**
     * Fill missing days with zero so the chart has no gaps.
     *
     * @param  \Illuminate\Support\Collection<string, mixed>  $rows
     * @return list<array{date: string, label: string, jumlah: int}>
     */
    private function trenHarian($rows, CarbonImmutable $now): array
    {
        $out = [];

        for ($i = 29; $i >= 0; $i--) {
            $d = $now->subDays($i)->toDateString();
            $out[] = [
                'date' => $d,
                'label' => $now->subDays($i)->format('d/m'),
                'jumlah' => (int) ($rows[$d] ?? 0),
            ];
        }

        return $out;
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    private function topUser(CarbonImmutable $bulanIni)
    {
        return Transaction::whereBetween('date', [
            $bulanIni->toDateString(),
            $bulanIni->endOfMonth()->toDateString(),
        ])
            ->selectRaw('user_id, COUNT(*) as jumlah')
            ->groupBy('user_id')
            ->orderByDesc('jumlah')
            ->limit(8)
            ->get()
            ->map(function ($row) {
                $row->user = User::find($row->user_id);

                return $row;
            });
    }
}
