<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Money;
use App\Support\Tanggal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * History with the legacy filter set:
     *   period : week (rolling 7 days) | month | custom
     *   asset  : any asset touched in either direction
     *   category
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $filter = $request->validate([
            'periode'  => ['nullable', 'in:week,month,custom'],
            'from'     => ['nullable', 'date'],
            'to'       => ['nullable', 'date'],
            'asset_id' => ['nullable', 'uuid'],
            'kategori' => ['nullable', 'uuid'],
            'type'     => ['nullable', 'in:income,expense,transfer'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
        ]);

        [$from, $to] = $this->resolvePeriod($filter);

        $perPage = (int) ($filter['per_page'] ?? 10);
        if (! in_array($perPage, [5, 10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $rows = $this->baseQuery($user, $filter)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $totals = $this->baseQuery($user, $filter)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->selectRaw('transactions.type as type, SUM(transactions.amount) as total')
            ->groupBy('transactions.type')
            ->pluck('total', 'type');

        return view('pages.history', [
            'rows'     => $rows,
            'filter'   => $filter,
            'from'     => $from,
            'to'       => $to,
            'aset'     => $user->assets,
            'kategori' => $user->categories,
            'totalIncome'  => (float) ($totals['income'] ?? 0),
            'totalExpense' => (float) ($totals['expense'] ?? 0),
        ]);
    }

    /**
     * CSV export with a UTF-8 BOM so Excel opens it without mangling accents.
     */
    public function exportCsv(Request $request): Response
    {
        $user = $request->user();
        $filter = $request->validate([
            'periode'  => ['nullable', 'in:week,month,custom'],
            'from'     => ['nullable', 'date'],
            'to'       => ['nullable', 'date'],
            'asset_id' => ['nullable', 'uuid'],
            'kategori' => ['nullable', 'uuid'],
            'type'     => ['nullable', 'in:income,expense,transfer'],
        ]);

        [$from, $to] = $this->resolvePeriod($filter);

        $rows = $this->baseQuery($user, $filter)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->orderBy('date')
            ->get();

        $filename = 'riwayat-transaksi-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        $handle = fopen('php://temp', 'r+');

        // BOM first.
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, ['Tanggal', 'Jenis', 'Kategori', 'Aset', 'Aset Tujuan', 'Nominal', 'Keterangan'], ';');

        foreach ($rows as $row) {
            $label = match ($row->type) {
                Transaction::TYPE_INCOME   => 'Pemasukan',
                Transaction::TYPE_EXPENSE  => 'Pengeluaran',
                default                    => 'Transfer',
            };

            fputcsv($handle, [
                $row->date?->format('Y-m-d'),
                $label,
                $this->safeCsvCell($row->category?->name ?? '-'),
                $this->safeCsvCell($row->asset?->name ?? '-'),
                $this->safeCsvCell($row->toAsset?->name ?? '-'),
                number_format((float) $row->amount, 0, ',', '.'),
                $this->safeCsvCell($row->description ?? ''),
            ], ';');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * PDF export via dompdf.
     */
    public function exportPdf(Request $request): Response
    {
        $user = $request->user();
        $filter = $request->validate([
            'periode'  => ['nullable', 'in:week,month,custom'],
            'from'     => ['nullable', 'date'],
            'to'       => ['nullable', 'date'],
            'asset_id' => ['nullable', 'uuid'],
            'kategori' => ['nullable', 'uuid'],
            'type'     => ['nullable', 'in:income,expense,transfer'],
        ]);

        [$from, $to] = $this->resolvePeriod($filter);

        $rows = $this->baseQuery($user, $filter)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->orderBy('date')
            ->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pages.exports.history-pdf', [
            'rows'    => $rows,
            'from'    => $from,
            'to'      => $to,
            'user'    => $user,
            'income'  => (float) $rows->where('type', 'income')->sum('amount'),
            'expense' => (float) $rows->where('type', 'expense')->sum('amount'),
        ])->setPaper('a4');

        $filename = 'riwayat-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf';

        return $pdf->download($filename);
    }

    // ----------------------------------------------------------------- helpers

    private function safeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && $value !== '-') {
            return "'".$value;
        }

        return $value;
    }

    /** @param array<string, mixed> $filter */
    private function baseQuery($user, array $filter): \Illuminate\Database\Eloquent\Builder
    {
        return Transaction::query()
            ->ownedBy($user->id)
            ->with(['category', 'asset', 'toAsset'])
            ->when($filter['asset_id'] ?? null, fn ($q, $id) => $q->involvingAsset($id))
            ->when($filter['kategori'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filter['type'] ?? null, fn ($q, $t) => $q->where('type', $t));
    }

    /**
     * Legacy semantics: "week" is a rolling 7 days, not a calendar week.
     *
     * @param  array<string, mixed>  $filter
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolvePeriod(array $filter): array
    {
        $period = $filter['periode'] ?? 'month';

        if ($period === 'custom') {
            $from = CarbonImmutable::parse($filter['from'] ?? now()->subMonth()->toDateString())->startOfDay();
            $to   = CarbonImmutable::parse($filter['to'] ?? now()->toDateString())->endOfDay();

            return $from->greaterThan($to)
                ? [$to->startOfDay(), $from->endOfDay()]
                : [$from, $to];
        }

        return match ($period) {
            'week' => [
                CarbonImmutable::now()->subDays(6)->startOfDay(),
                CarbonImmutable::now()->endOfDay(),
            ],
            default => [
                CarbonImmutable::now()->startOfMonth(),
                CarbonImmutable::now()->endOfMonth(),
            ],
        };
    }
}
