@extends('layouts.app')

@section('title', 'Riwayat')
@section('page-title', 'Riwayat')
@section('page-subtitle', 'Saring dan ekspor transaksi kamu')

@section('content')
    @php
        $activeFilter = (($filter['periode'] ?? 'month') !== 'month')
            || ($filter['asset_id'] ?? '') !== ''
            || ($filter['kategori'] ?? '') !== ''
            || ($filter['from'] ?? '') !== ''
            || ($filter['to'] ?? '') !== '';
    @endphp

    {{-- ---------- filter toggle ---------- --}}
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <button type="button" class="btn {{ $activeFilter ? 'btn-primary' : 'btn-secondary' }}"
                data-filter-target="#history-filters"
                aria-expanded="{{ $activeFilter ? 'true' : 'false' }}"
                aria-controls="history-filters">
            <i class="fa-solid fa-filter" aria-hidden="true"></i>
            Filter
            @if ($activeFilter)
                <span class="badge badge-neutral">1</span>
            @endif
        </button>

        <div class="flex gap-2 flex-wrap">
            <a class="btn btn-secondary btn-sm"
               href="{{ route('history.export.csv', array_merge($filter, ['periode' => $filter['periode'] ?? 'month'])) }}">
                <i class="fa-solid fa-file-csv" aria-hidden="true"></i> CSV
            </a>
            <a class="btn btn-secondary btn-sm"
               href="{{ route('history.export.pdf', array_merge($filter, ['periode' => $filter['periode'] ?? 'month'])) }}">
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i> PDF
            </a>
        </div>
    </div>

    {{-- ---------- filters ---------- --}}
    @php $periodeHistory = $filter['periode'] ?? 'month'; @endphp
    <form method="GET" action="{{ route('history.index') }}" class="card card-pad mb-4"
          id="history-filters" @if(! $activeFilter) hidden @endif>
        <input type="hidden" name="periode" id="history-periode" value="{{ $periodeHistory }}">
        <div class="flex gap-2 mb-4 flex-wrap" role="group" aria-label="Periode">
            @foreach (['week' => '7 Hari', 'month' => 'Bulan Ini', 'custom' => 'Kustom'] as $val => $label)
                <button type="{{ $val === 'custom' ? 'button' : 'submit' }}"
                        data-periode-btn="{{ $val }}"
                        class="btn btn-sm {{ $periodeHistory === $val ? 'btn-primary' : 'btn-secondary' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="grid-2">
            <div class="field m-0" data-custom-only @if($periodeHistory !== 'custom') hidden @endif>
                <label class="label" for="from">Dari tanggal</label>
                <input type="date" id="from" name="from" class="input" value="{{ $filter['from'] ?? '' }}">
            </div>

            <div class="field m-0" data-custom-only @if($periodeHistory !== 'custom') hidden @endif>
                <label class="label" for="to">Sampai tanggal</label>
                <input type="date" id="to" name="to" class="input" value="{{ $filter['to'] ?? '' }}">
            </div>

            <div class="field m-0">
                <label class="label" for="asset_id">Aset</label>
                <select id="asset_id" name="asset_id" class="select">
                    <option value="">Semua aset</option>
                    @foreach ($aset as $a)
                        <option value="{{ $a->id }}" @selected(($filter['asset_id'] ?? '') === $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
                <p class="field-hint">Transfer ikut muncul di aset asal dan tujuan.</p>
            </div>

            <div class="field m-0">
                <label class="label" for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="select">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected(($filter['kategori'] ?? '') === $k->id)>
                            {{ $k->name }} ({{ $k->type === 'income' ? 'pemasukan' : 'pengeluaran' }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex gap-2 mt-4 flex-wrap">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-check" aria-hidden="true"></i> Terapkan
            </button>
            @if ($activeFilter)
                <a href="{{ route('history.index', ['periode' => 'month']) }}" class="btn btn-ghost btn-sm">Reset filter</a>
            @endif
        </div>
    </form>

    {{-- ---------- summary ---------- --}}
    <div class="stat-grid mb-4">
        <div class="stat stat-income">
            <div class="stat-label">Total Pemasukan</div>
            <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($totalIncome) }}</p>
        </div>
        <div class="stat stat-expense">
            <div class="stat-label">Total Pengeluaran</div>
            <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($totalExpense) }}</p>
        </div>
        <div class="stat {{ $totalIncome - $totalExpense >= 0 ? 'stat-income' : 'stat-expense' }}">
            <div class="stat-label">Selisih</div>
            <p class="stat-value {{ $totalIncome - $totalExpense >= 0 ? 'amount-income' : 'amount-expense' }}">
                {{ \App\Support\Money::rupiah($totalIncome - $totalExpense) }}
            </p>
            <p class="stat-meta">
                {{ \App\Support\Tanggal::pendek($from) }} &ndash; {{ \App\Support\Tanggal::pendek($to) }}
            </p>
        </div>
    </div>

    {{-- ---------- table ---------- --}}
    <div class="card">
        <div class="card-head flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2">
                <h2 class="font-semibold">{{ $rows->total() }} transaksi</h2>
                @if ($rows->total() > 0)
                    <span class="text-xs text-subtle">(Halaman {{ $rows->currentPage() }} dari {{ max(1, $rows->lastPage()) }})</span>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <label for="per_page_select" class="text-xs text-muted">Tampilkan:</label>
                <select id="per_page_select"
                        class="select select-compact input-auto-sm"
                        data-on-change="navigate"
                        data-navigate-url="{{ url()->current() . '?' . (count(request()->except('per_page', 'page')) ? http_build_query(request()->except('per_page', 'page')) . '&' : '') . 'per_page=' }}"
                        aria-label="Jumlah transaksi per halaman">
                    @foreach ([5 => '5', 10 => '10', 25 => '25', 50 => '50', 100 => '100'] as $ppVal => $ppLabel)
                        <option value="{{ $ppVal }}" @selected((int) ($filter['per_page'] ?? 10) === $ppVal)>
                            {{ $ppLabel }} / hal
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($rows->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-inbox" aria-hidden="true"></i></span>
                <p class="empty-title">Tidak ada transaksi</p>
                <p class="empty-text">Coba ubah filter periode, aset, atau kategori.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Riwayat transaksi</caption>
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Aset</th>
                            <th scope="col" class="num">Nominal</th>
                            <th scope="col" class="actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $trx)
                            <tr>
                                <td class="text-sm nowrap">{{ \App\Support\Tanggal::pendek($trx->date) }}</td>
                                <td>
                                    @if ($trx->isTransfer())
                                        <span class="badge badge-info">Transfer</span>
                                    @else
                                        <span class="badge {{ $trx->type === 'income' ? 'badge-income' : 'badge-expense' }}">
                                            {{ $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                                        </span>
                                    @endif
                                    <div class="text-sm text-muted truncate max-180">
                                        {{ $trx->category?->name ?? ($trx->description ?? '—') }}
                                    </div>
                                </td>
                                <td class="text-sm">
                                    @if ($trx->isTransfer())
                                        {{ $trx->asset?->name }} &rarr; {{ $trx->toAsset?->name }}
                                    @else
                                        {{ $trx->asset?->name ?? '—' }}
                                    @endif
                                </td>
                                <td class="num">
                                    <span class="amount {{ $trx->isTransfer() ? '' : ($trx->type === 'income' ? 'amount-income' : 'amount-expense') }}">
                                        {{ !$trx->isTransfer() ? ($trx->type === 'income' ? '+' : '-') : '' }}{{ \App\Support\Money::rupiah($trx->amount) }}
                                    </span>
                                </td>
                                <td class="actions">
                                    @if ($trx->image_path)
                                        <a href="{{ asset('storage/' . $trx->image_path) }}" target="_blank"
                                           class="btn btn-ghost btn-icon btn-sm" aria-label="Lihat Struk" title="Lihat Struk / Bukti">
                                            <i class="fa-solid fa-receipt text-brand" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('transactions.edit', $trx) }}" class="btn btn-ghost btn-icon btn-sm" aria-label="Edit transaksi">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <form class="inline" method="POST" action="{{ route('transactions.destroy', $trx) }}"
                                          data-confirm="Hapus transaksi ini? Saldo aset akan dikembalikan seperti semula."
                                          data-confirm-title="Hapus transaksi"
                                          data-confirm-text="Ya, hapus"
                                          data-confirm-danger="true">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                                aria-label="Hapus transaksi">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot">{{ $rows->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const periodeInput = document.getElementById('history-periode');
    const customFields = document.querySelectorAll('[data-custom-only]');
    const buttons = document.querySelectorAll('[data-periode-btn]');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const val = btn.dataset.periodeBtn;
            if (periodeInput) periodeInput.value = val;
            buttons.forEach(function (b) {
                b.className = 'btn btn-sm ' + (b === btn ? 'btn-primary' : 'btn-secondary');
            });
            const isCustom = val === 'custom';
            customFields.forEach(function (el) { el.hidden = !isCustom; });
        });
    });
});
</script>
@endpush
