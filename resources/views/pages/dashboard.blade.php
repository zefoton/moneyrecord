@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan keuangan: ' . $labelPeriode)

@section('content')

@include('partials.announcement-banner')

@if (session('just_logged_in'))
    <div class="alert alert-info flex items-center justify-between gap-3 mb-4" role="status">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-brand" aria-hidden="true"></i>
            <span>Selamat datang kembali, <strong>{{ auth()->user()->nama_lengkap ?: auth()->user()->username }}</strong>! Anda berhasil masuk ke Money Record.</span>
        </div>
        <button type="button" class="btn btn-sm btn-ghost" data-dismiss="alert" aria-label="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
@endif

{{-- ---------- Date Range Filter & Asset Picker Toolbar ---------- --}}
<div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
    <div class="dashboard-filter-desktop">
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2 flex-wrap">
            @if(request('chart_flow'))
                <input type="hidden" name="chart_flow" value="{{ request('chart_flow') }}">
            @endif
            @if(request('chart_cat'))
                <input type="hidden" name="chart_cat" value="{{ request('chart_cat') }}">
            @endif
            <div class="flex items-center gap-1.5">
                <label for="filter-from" class="text-xs font-semibold text-muted">Dari</label>
                <input type="date" id="filter-from" name="from" value="{{ $dari->format('Y-m-d') }}" class="input input-sm">
            </div>
            <div class="flex items-center gap-1.5">
                <label for="filter-to" class="text-xs font-semibold text-muted">Sampai</label>
                <input type="date" id="filter-to" name="to" value="{{ $sampai->format('Y-m-d') }}" class="input input-sm">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-filter" aria-hidden="true"></i>
                <span>Terapkan</span>
            </button>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm" title="Kembali ke Bulan Ini">
                Bulan Ini
            </a>
        </form>
    </div>

    <div class="dashboard-filter-mobile flex items-center gap-2">
        <button type="button" class="btn btn-secondary btn-sm" data-open-modal="dashboard-date-filter-modal">
            <i class="fa-solid fa-calendar-days text-brand" aria-hidden="true"></i>
            <span>Rentang Tanggal ({{ $labelPeriode }})</span>
        </button>
    </div>

    <button type="button" class="btn btn-secondary btn-sm"
            data-open-modal="asset-picker"
            aria-haspopup="dialog">
        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
        <span>Pilih Aset ({{ $aset->count() }})</span>
    </button>
</div>

{{-- ---------- Stat tiles (4 columns with real data sparklines) ---------- --}}
<div class="stat-grid stat-grid-4 mb-4">
    <div class="stat stat-brand">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
            Uangmu Sekarang
        </div>
        <p class="stat-value">{{ \App\Support\Money::rupiah($totalSaldo) }}</p>
        <p class="stat-meta">
            @if ($aset->isEmpty())
                <span class="text-subtle">Belum ada aset dipilih</span>
            @else
                dari {{ $aset->count() }} aset
            @endif
        </p>
        {!! \App\Support\SvgChart::sparkline($sparklines['saldo'] ?? [], 'brand') !!}
    </div>

    <div class="stat stat-income">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i></span>
            Pemasukan
        </div>
        <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($ringkasan['income']) }}</p>
        <p class="stat-meta">{{ $labelPeriode }}</p>
        {!! \App\Support\SvgChart::sparkline($sparklines['income'] ?? [], 'income') !!}
    </div>

    <div class="stat stat-expense">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-arrow-trend-down" aria-hidden="true"></i></span>
            Pengeluaran
        </div>
        <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($ringkasan['expense']) }}</p>
        <p class="stat-meta">{{ $labelPeriode }}</p>
        {!! \App\Support\SvgChart::sparkline($sparklines['expense'] ?? [], 'expense') !!}
    </div>

    <div class="stat {{ $ringkasan['net'] >= 0 ? 'stat-income' : 'stat-expense' }}">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
            Selisih
        </div>
        <p class="stat-value {{ $ringkasan['net'] >= 0 ? 'amount-income' : 'amount-expense' }}">
            {{ \App\Support\Money::rupiah($ringkasan['net']) }}
        </p>
        <p class="stat-meta">
            @if ($ringkasan['net'] >= 0)
                <span class="amount-income">Surplus</span>
            @else
                <span class="amount-expense">Defisit</span>
            @endif
        </p>
        {!! \App\Support\SvgChart::sparkline($sparklines['net'] ?? [], $ringkasan['net'] >= 0 ? 'income' : 'expense') !!}
    </div>
</div>

{{-- ---------- Hutang & Piutang (Collapsible 2 Columns) ---------- --}}
<details class="mb-4" open>
    <summary class="cursor-pointer flex items-center justify-between mb-2">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-scale-balanced text-accent" aria-hidden="true"></i>
            <h2 class="font-semibold fs-100">Hutang &amp; Piutang</h2>
        </div>
        <span class="text-xs text-muted"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i> Buka / Tutup</span>
    </summary>
    <div class="grid-2">
        {{-- Kolom Kiri: Piutang --}}
        <div class="card card-pad">
            <div class="flex items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="stat-icon text-income"><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i></span>
                    <div>
                        <h3 class="font-semibold text-sm">Piutang</h3>
                        <p class="text-xs text-muted">Uangmu yang ada di orang lain</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="badge badge-income font-semibold">{{ \App\Support\Money::rupiah($totalPiutang) }}</span>
                </div>
            </div>

            @if ($piutangList->isEmpty())
                <p class="text-muted text-sm py-2">Tidak ada piutang aktif yang belum lunas.</p>
            @else
                <div class="flex flex-col gap-2">
                    @foreach ($piutangList->take(5) as $p)
                        <div class="flex items-center justify-between py-2 border-b border-border/50 text-sm">
                            <div class="min-w-0">
                                <a href="{{ route('debts.show', $p) }}" class="font-medium hover:underline truncate block">
                                    {{ $p->contact?->name ?? $p->name }}
                                </a>
                                <div class="text-xs text-muted flex items-center gap-2">
                                    @if ($p->due_date)
                                        <span class="{{ $p->isOverdue() ? 'text-danger font-semibold' : '' }}">
                                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                            {{ \App\Support\Tanggal::pendek($p->due_date) }}
                                        </span>
                                    @else
                                        <span>Tanpa tempo</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="font-semibold amount-income">{{ \App\Support\Money::rupiah($p->remaining()) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-3 pt-2 text-right">
                <a href="{{ route('debts.index', ['type' => 'piutang']) }}" class="text-xs text-muted hover:text-white">
                    Lihat semua piutang <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        {{-- Kolom Kanan: Hutang --}}
        <div class="card card-pad">
            <div class="flex items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="stat-icon text-expense"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></span>
                    <div>
                        <h3 class="font-semibold text-sm">Hutang</h3>
                        <p class="text-xs text-muted">Kewajiban yang harus kamu bayar</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="badge badge-danger font-semibold">{{ \App\Support\Money::rupiah($totalHutang) }}</span>
                </div>
            </div>

            @if ($hutangList->isEmpty())
                <p class="text-muted text-sm py-2">Tidak ada hutang aktif yang belum dibayar.</p>
            @else
                <div class="flex flex-col gap-2">
                    @foreach ($hutangList->take(5) as $h)
                        <div class="flex items-center justify-between py-2 border-b border-border/50 text-sm">
                            <div class="min-w-0">
                                <a href="{{ route('debts.show', $h) }}" class="font-medium hover:underline truncate block">
                                    {{ $h->contact?->name ?? $h->name }}
                                </a>
                                <div class="text-xs text-muted flex items-center gap-2">
                                    @if ($h->due_date)
                                        <span class="{{ $h->isOverdue() ? 'text-danger font-semibold' : '' }}">
                                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                            {{ \App\Support\Tanggal::pendek($h->due_date) }}
                                        </span>
                                    @else
                                        <span>Tanpa tempo</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="font-semibold amount-expense">{{ \App\Support\Money::rupiah($h->remaining()) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-3 pt-2 text-right">
                <a href="{{ route('debts.index', ['type' => 'hutang']) }}" class="text-xs text-muted hover:text-white">
                    Lihat semua hutang <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</details>

{{-- ---------- Budget bars (Collapsible) ---------- --}}
<details class="mb-4" open>
    <summary class="cursor-pointer flex items-center justify-between mb-2">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-bullseye text-accent" aria-hidden="true"></i>
            <h2 class="font-semibold fs-100">Target &amp; Batasan Anggaran</h2>
        </div>
        <span class="text-xs text-muted"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i> Buka / Tutup</span>
    </summary>
    <div class="grid-2">
        @foreach ([[
            'title' => 'Batasan Pengeluaran',
            'icon'  => 'fa-solid fa-hand-holding-dollar',
            'data'  => $anggaran,
            'enabled' => auth()->user()->budgetSetting?->expense_limit_enabled,
        ], [
            'title' => 'Target Pemasukan',
            'icon'  => 'fa-solid fa-bullseye',
            'data'  => $target,
            'enabled' => auth()->user()->budgetSetting?->income_target_enabled,
        ]] as $bar)
            <div class="card card-pad">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <h3 class="font-semibold text-sm">
                        <i class="{{ $bar['icon'] }} text-muted" aria-hidden="true"></i>
                        {{ $bar['title'] }}
                    </h3>
                    @if (! $bar['enabled'] || $bar['data']['total'] <= 0)
                        <span class="badge badge-neutral">Tidak aktif</span>
                    @elseif ($bar['data']['level'] === 'danger')
                        <span class="badge badge-danger">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            Melampaui
                        </span>
                    @endif
                </div>

                @if ($bar['enabled'] && $bar['data']['total'] > 0)
                    <div class="flex items-baseline justify-between mb-2">
                        <span class="amount text-lg">
                            {{ \App\Support\Money::rupiah($bar['data']['used']) }}
                        </span>
                        <span class="text-sm text-muted">
                            dari {{ \App\Support\Money::rupiah($bar['data']['total']) }}
                        </span>
                    </div>

                    <div class="progress"
                         role="progressbar"
                         aria-valuenow="{{ (int) $bar['data']['percent'] }}"
                         aria-valuemin="0" aria-valuemax="100"
                         aria-label="{{ $bar['title'] }}">
                        <div class="progress-bar {{ $bar['data']['level'] }}"
                             data-width="{{ (int) round(min(100, $bar['data']['percent'])) }}"></div>
                    </div>

                    <p class="text-sm mt-2 {{ $bar['data']['level'] === 'danger' ? 'amount-expense' : 'text-muted' }}">
                        {{ number_format($bar['data']['percent'], 1) }}% terpakai
                        @if ($bar['data']['level'] === 'danger')
                            - lebih {{ \App\Support\Money::rupiah(abs($bar['data']['remaining'])) }} dari target.
                        @elseif ($bar['data']['remaining'] >= 0)
                            - sisa {{ \App\Support\Money::rupiah($bar['data']['remaining']) }}.
                        @else
                            - sudah lewat {{ \App\Support\Money::rupiah(abs($bar['data']['remaining'])) }}.
                        @endif
                    </p>
                @else
                    <p class="text-muted text-sm">
                        Aktifkan di <a href="{{ route('settings.index') }}">Pengaturan</a> untuk melihat progres
                        {{ strtolower($bar['title']) }}.
                    </p>
                @endif
            </div>
        @endforeach
    </div>
</details>

{{-- ---------- Charts (2 Columns: Cashflow Flow on Left, Categories on Right) ---------- --}}
@php
    $chartFlow = request('chart_flow', 'bar');
    $chartCat  = request('chart_cat', 'bar');
@endphp
<div class="grid-2 mb-4">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="font-semibold">{{ in_array($chartFlow, ['line', 'area']) ? 'Tren Arus Kas Harian' : 'Pemasukan vs Pengeluaran' }}</h2>
                <span class="text-xs text-subtle">{{ $labelPeriode }}</span>
            </div>
            @include('partials.chart-type-switch', ['chart' => $chartFlow, 'paramName' => 'chart_flow', 'idSuffix' => 'dash-flow'])
        </div>
        <div class="card-body">
            <div class="chart-canvas">
                @if (in_array($chartFlow, ['line', 'area']) && !empty($chartArusKas))
                    @include('partials.chart', [
                        'rows' => $chartArusKas,
                        'type' => $chartFlow,
                    ])
                @else
                    @include('partials.chart', [
                        'rows' => [
                            ['label' => 'Pemasukan', 'value' => (int) $ringkasan['income']],
                            ['label' => 'Pengeluaran', 'value' => (int) $ringkasan['expense']],
                        ],
                        'type' => $chartFlow === 'pie' ? 'pie' : $chartFlow,
                    ])
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="font-semibold">Kategori Pengeluaran</h2>
                <span class="text-xs text-subtle">{{ $jumlahKategori }} kategori</span>
            </div>
            @include('partials.chart-type-switch', ['chart' => $chartCat, 'paramName' => 'chart_cat', 'idSuffix' => 'dash-cat'])
        </div>
        <div class="card-body">
            @if ($perKategori->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span>
                    <p class="empty-title">Belum ada pengeluaran</p>
                    <p class="empty-text">Catat pengeluaran pertamamu, dan grafiknya akan muncul di sini.</p>
                    <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">Tambah Transaksi</a>
                </div>
            @else
                <div class="chart-canvas">
                    @include('partials.chart', [
                        'rows' => $perKategori->map(fn ($k) => ['label' => $k->name, 'value' => (int) $k->total])->all(),
                        'type' => $chartCat === 'pie' ? 'pie' : $chartCat,
                        'horizontal' => true,
                        'max' => 7,
                    ])
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ---------- Assets (Top 5) + Recent Transactions (5 Latest) ---------- --}}
<div class="grid-2 mb-4">
    {{-- Aset Keuangan Kamu (List Top 5) --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="font-semibold">Aset Keuangan Kamu</h2>
                <span class="text-xs text-subtle">5 aset saldo teratas</span>
            </div>
        </div>
        <div class="card-body">
            @if ($topAset->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                    <p class="empty-title">Belum ada aset</p>
                    <p class="empty-text">Tambahkan dompet, rekening, atau investasi untuk mulai mencatat.</p>
                    <a href="{{ route('assets.index') }}" class="btn btn-primary btn-sm">Tambah Aset</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="sr-only">Lima aset saldo teratas</caption>
                        <tbody>
                            @foreach ($topAset as $item)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <span class="stat-icon stat-icon-sm">
                                                <i class="fa-solid {{ $item->type === 'bank' ? 'fa-building-columns' : ($item->type === 'investment' ? 'fa-chart-line' : 'fa-wallet') }} text-brand" aria-hidden="true"></i>
                                            </span>
                                            <div>
                                                <div class="font-semibold truncate max-150">{{ $item->name }}</div>
                                                <div class="text-xs text-subtle">{{ ucfirst($item->type ?? 'rekening') }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="num">
                                        <span class="amount font-semibold {{ $item->balance < 0 ? 'amount-expense' : '' }}">
                                            {{ \App\Support\Money::rupiah($item->balance) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($semuaAset->isNotEmpty())
            <div class="card-foot">
                <a href="{{ route('assets.index') }}" class="btn btn-secondary btn-sm w-full">
                    Lihat Semua Aset ({{ $semuaAset->count() }}) <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        @endif
    </div>

    {{-- Transaksi Terbaru (5 Transaksi) --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="font-semibold">Transaksi Terbaru</h2>
                <span class="text-xs text-subtle">5 transaksi terakhir</span>
            </div>
        </div>
        <div class="card-body">
            @if ($transaksiTerbaru->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                    <p class="empty-title">Belum ada transaksi</p>
                    <p class="empty-text">Catat pemasukan atau pengeluaran pertamamu.</p>
                    <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">Tambah Transaksi</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="sr-only">Lima transaksi terakhir</caption>
                        <tbody>
                            @foreach ($transaksiTerbaru as $trx)
                                <tr>
                                    <td>
                                        <div class="truncate max-150">
                                            {{ $trx->category?->name ?? ($trx->isTransfer() ? 'Transfer' : 'Tanpa kategori') }}
                                        </div>
                                        <div class="text-xs text-subtle">
                                            {{ \App\Support\Tanggal::pendek($trx->date) }}
                                        </div>
                                    </td>
                                    <td class="num">
                                        @if ($trx->isTransfer())
                                            <span class="text-xs text-muted">
                                                {{ $trx->asset?->name }} &rarr; {{ $trx->toAsset?->name }}
                                            </span>
                                        @else
                                            <span class="amount {{ $trx->type === 'income' ? 'amount-income' : 'amount-expense' }}">
                                                {{ $trx->type === 'income' ? '+' : '-' }}{{ \App\Support\Money::rupiah($trx->amount) }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($transaksiTerbaru->isNotEmpty())
            <div class="card-foot">
                <a href="{{ route('history.index') }}" class="btn btn-secondary btn-sm w-full">
                    Lihat Semua Transaksi <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        @endif
    </div>
</div>

{{-- ---------- Asset picker modal ---------- --}}
<div class="modal-backdrop" id="asset-picker" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="asset-picker-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="asset-picker-title">Pilih Aset untuk &ldquo;Uangmu&rdquo;</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.selected') }}" id="asset-picker-form">
            @csrf
            <div class="modal-body">
                <p class="text-muted text-sm mb-4">
                    Aset yang dipilih menentukan angka yang tampil di Dashboard, Riwayat, dan Analisis.
                    Biarkan kosong untuk memakai semua aset.
                </p>

                <div class="flex gap-2 mb-4 flex-wrap">
                    <button type="button" class="btn btn-secondary btn-sm" data-select-all="all">Pilih semua</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-select-all="none">Kosongkan</button>
                </div>

                <div class="grid-2">
                    @forelse ($semuaAset as $item)
                        <label class="checkbox card card-pad no-shadow">
                            <input type="checkbox" name="assets[]" value="{{ $item->id }}"
                                   data-asset-checkbox
                                   @checked(in_array($item->id, $aset->pluck('id')->all(), true))>
                            <span>
                                <span class="font-semibold">{{ $item->name }}</span><br>
                                <span class="text-sm text-muted">{{ \App\Support\Money::rupiah($item->balance) }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="text-muted">Kamu belum punya aset. <a href="{{ route('assets.index') }}">Tambah aset dulu</a>.</p>
                    @endforelse
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pilihan</button>
            </div>
        </form>
    </div>
</div>

{{-- Mobile Date Filter Modal --}}
<div class="modal-backdrop" id="dashboard-date-filter-modal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="dfm-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="dfm-title">Filter Rentang Tanggal</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <form method="GET" action="{{ route('dashboard') }}">
            @if(request('chart_flow'))
                <input type="hidden" name="chart_flow" value="{{ request('chart_flow') }}">
            @endif
            @if(request('chart_cat'))
                <input type="hidden" name="chart_cat" value="{{ request('chart_cat') }}">
            @endif
            <div class="modal-body">
                <div class="field mb-3">
                    <label class="label" for="m-filter-from">Dari Tanggal</label>
                    <input type="date" id="m-filter-from" name="from" value="{{ $dari->format('Y-m-d') }}" class="input" required>
                </div>
                <div class="field mb-3">
                    <label class="label" for="m-filter-to">Sampai Tanggal</label>
                    <input type="date" id="m-filter-to" name="to" value="{{ $sampai->format('Y-m-d') }}" class="input" required>
                </div>
                <div class="flex gap-2 flex-wrap mb-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm flex-1 text-center">
                        Bulan Ini
                    </a>
                    <a href="{{ route('dashboard', ['from' => now()->subDays(30)->format('Y-m-d'), 'to' => now()->format('Y-m-d')]) }}" class="btn btn-ghost btn-sm flex-1 text-center">
                        30 Hari Terakhir
                    </a>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
