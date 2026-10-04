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

        $query = Transaction::query()
            ->ownedBy($user->id)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->when($filter['asset_id'] ?? null, fn ($q, $id) => $q->involvingAsset($id))
            ->when($filter['kategori'] ?? null, fn ($q, $id) => $q->where('category_id', $id));

        $ringkasan = Statistik::ringkasan($user, $from, $to, $aset);

        $perKategoriExpense = Statistik::perKategori($user, $from, $to, $aset, Transaction::TYPE_EXPENSE);
        $perKategoriIncome  = Statistik::perKategori($user, $from, $to, $aset, Transaction::TYPE_INCOME);

        $tren = Statistik::trenHarian($user, $from, $to, $aset);

        $jumlahHari = $from->diffInDays($to) + 1;
        $rataPerHari = $jumlahHari > 0 ? $ringkasan['expense'] / $jumlahHari : 0.0;

        $totalTabungan = (float) $query->where('type', Transaction::TYPE_EXPENSE)
            ->sum('amount');

        $skor = Statistik::skorKesehatan(
            $ringkasan['income'],
            $ringkasan['expense'],
            max(0.0, $ringkasan['net'])
        );

        // Comparison: same-length window immediately before this one.
        $panjang = $from->diffInDays($to) + 1;
        $sebelumnya = Statistik::ringkasan(
            $user,
            $from->subDays($panjang),
            $from->subDay(),
            $aset
        );

        return view('pages.analisis', [
            'filter'        => $filter,
            'from'          => $from,
            'to'            => $to,
            'aset'          => $aset,
            'semuaAset'     => $semuaAset,
            'kategori'      => $user->categories,
            'ringkasan'     => $ringkasan,
            'sebelumnya'    => $sebelumnya,
            'perKategoriExpense' => $perKategoriExpense,
            'perKategoriIncome'  => $perKategoriIncome,
            'tren'          => $tren,
            'rataPerHari'   => $rataPerHari,
            'jumlahHari'    => $jumlahHari,
            'skor'          => $skor,
            'totalSaldo'    => Statistik::totalSaldo($semuaAset),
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
            return [
                CarbonImmutable::parse($filter['from'] ?? now()->startOfMonth()->toDateString())->startOfDay(),
                CarbonImmutable::parse($filter['to'] ?? now()->toDateString())->endOfDay(),
            ];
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
