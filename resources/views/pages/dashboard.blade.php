@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan keuanganmu bulan ' . \App\Support\Tanggal::bulan($bulan))

@section('content')

{{-- ---------- Month switcher ---------- --}}
<div class="flex items-center justify-between gap-3 flex-wrap mb-4">
    <div class="flex items-center gap-2">
        @if (\App\Support\Tanggal::pilihanBulan(1, $bulan->subMonth())[0]['value'] !== $bulan->format('Y-m'))
            <a href="{{ route('dashboard', ['bulan' => $bulan->subMonth()->format('Y-m')]) }}"
               class="btn btn-secondary btn-icon btn-sm" aria-label="Bulan sebelumnya" rel="prev">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </a>
        @endif

        <label class="sr-only" for="bulan-filter">Pilih bulan</label>
        <select id="bulan-filter" class="select" style="width:auto;min-width:170px"
                onchange="window.location.href='{{ route('dashboard') }}?bulan='+this.value">
            @foreach ($pilihanBulan as $opsi)
                <option value="{{ $opsi['value'] }}" @selected($opsi['value'] === $bulan->format('Y-m'))>
                    {{ $opsi['label'] }}
                </option>
            @endforeach
        </select>

        @if ($bulan->format('Y-m') !== now()->format('Y-m'))
            <a href="{{ route('dashboard', ['bulan' => now()->format('Y-m')]) }}" class="btn btn-ghost btn-sm">
                Bulan ini
            </a>
        @endif
    </div>

    <button type="button" class="btn btn-secondary btn-sm" id="open-asset-picker">
        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
        Pilih Aset ({{ $aset->count() }})
    </button>
</div>

{{-- ---------- Stat tiles ---------- --}}
<div class="stat-grid mb-4">
    <div class="stat" style="--stat-accent: var(--brand-600)">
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
    </div>

    <div class="stat" style="--stat-accent: var(--income); --stat-icon-bg: var(--income-bg)">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i></span>
            Pemasukan
        </div>
        <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($ringkasan['income']) }}</p>
        <p class="stat-meta">{{ \App\Support\Tanggal::bulan($bulan) }}</p>
    </div>

    <div class="stat" style="--stat-accent: var(--expense); --stat-icon-bg: var(--expense-bg)">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-arrow-trend-down" aria-hidden="true"></i></span>
            Pengeluaran
        </div>
        <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($ringkasan['expense']) }}</p>
        <p class="stat-meta">{{ \App\Support\Tanggal::bulan($bulan) }}</p>
    </div>

    <div class="stat" style="--stat-accent: {{ $ringkasan['net'] >= 0 ? 'var(--income)' : 'var(--expense)' }}; --stat-icon-bg: {{ $ringkasan['net'] >= 0 ? 'var(--income-bg)' : 'var(--expense-bg)' }}">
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
    </div>
</div>

{{-- ---------- Budget bars ---------- --}}
<div class="grid-2 mb-4">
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
                <h2 class="font-semibold">
                    <i class="{{ $bar['icon'] }} text-muted" aria-hidden="true"></i>
                    {{ $bar['title'] }}
                </h2>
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
                         style="width: {{ min(100, $bar['data']['percent']) }}%"></div>
                </div>

                <p class="text-sm mt-2 {{ $bar['data']['level'] === 'danger' ? 'amount-expense' : 'text-muted' }}">
                    {{ number_format($bar['data']['percent'], 1) }}% terpakai
                    @if ($bar['data']['level'] === 'danger')
                        &mdash; lebih {{ \App\Support\Money::rupiah(abs($bar['data']['remaining'])) }} dari target.
                    @elseif ($bar['data']['remaining'] >= 0)
                        &mdash; sisa {{ \App\Support\Money::rupiah($bar['data']['remaining']) }}.
                    @else
                        &mdash; sudah lewat {{ \App\Support\Money::rupiah(abs($bar['data']['remaining'])) }}.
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

{{-- ---------- Charts ---------- --}}
<div class="grid-2 mb-4">
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Pemasukan vs Pengeluaran</h2>
            <span class="text-xs text-subtle">{{ \App\Support\Tanggal::bulan($bulan) }}</span>
        </div>
        <div class="card-body">
            <div style="position:relative;height:260px">
                <canvas id="chart-comparison"
                        data-income="{{ $ringkasan['income'] }}"
                        data-expense="{{ $ringkasan['expense'] }}"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Kategori Pengeluaran</h2>
            <span class="text-xs text-subtle">{{ $jumlahKategori }} kategori</span>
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
                <div style="position:relative;height:260px">
                    <canvas id="chart-categories"
                            data-items="{{ $perKategori->map(fn ($k) => ['name' => $k->name, 'total' => (float) $k->total])->toJson() }}"></canvas>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ---------- Assets + recent transactions ---------- --}}
<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Aset Keuangan Kamu</h2>
            <a href="{{ route('assets.index') }}" class="btn btn-ghost btn-sm">
                Kelola <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="card-body">
            @if ($aset->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                    <p class="empty-title">Belum ada aset</p>
                    <p class="empty-text">Tambahkan dompet, rekening, atau investasi untuk mulai mencatat.</p>
                    <a href="{{ route('assets.index') }}" class="btn btn-primary btn-sm">Tambah Aset</a>
                </div>
            @else
                <div class="grid-2">
                    @foreach ($aset as $item)
                        <div class="card card-pad card-hover" style="box-shadow:none">
                            <p class="text-sm text-muted truncate">{{ $item->name }}</p>
                            <p class="amount text-lg mt-1" style="color: {{ $item->balance < 0 ? 'var(--expense)' : 'inherit' }}">
                                {{ \App\Support\Money::rupiah($item->balance) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Transaksi Terbaru</h2>
            <a href="{{ route('history.index') }}" class="btn btn-ghost btn-sm">
                Semua <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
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
                        <caption class="sr-only">Delapan transaksi terakhir</caption>
                        <tbody>
                            @foreach ($transaksiTerbaru as $trx)
                                <tr>
                                    <td>
                                        <div class="truncate" style="max-width:150px">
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
                        <label class="checkbox card card-pad" style="box-shadow:none">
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
