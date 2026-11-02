@extends('layouts.app')

@section('title', 'Ringkasan · ' . $book->name)
@section('page-title', $book->name)
@section('page-subtitle', 'Ringkasan keuangan bersama periode ' . $labelPeriode)

@section('content')

@include('pages.shared.partials.shared-sidebar')

{{-- ---------- Date Filter Toolbar ---------- --}}
<div class="card card-pad mb-4">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <form method="GET" action="{{ route('shared.show', $book) }}" class="flex items-center gap-2 flex-wrap">
            <div class="flex items-center gap-1">
                <label for="shared_from" class="text-xs text-muted font-medium">Dari:</label>
                <input type="date" id="shared_from" name="from" value="{{ $dari->format('Y-m-d') }}"
                       class="input select-compact input-auto-sm">
            </div>
            <div class="flex items-center gap-1">
                <label for="shared_to" class="text-xs text-muted font-medium">Sampai:</label>
                <input type="date" id="shared_to" name="to" value="{{ $sampai->format('Y-m-d') }}"
                       class="input select-compact input-auto-sm">
            </div>
            <button type="submit" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan
            </button>
            <a href="{{ route('shared.show', $book) }}" class="btn btn-ghost btn-sm">Bulan Ini</a>
        </form>

        <button type="button" class="btn btn-primary btn-sm" data-open-modal="shared-trx-create">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Catat Transaksi Bersama
        </button>
    </div>
</div>

{{-- ---------- 4 Stat Tiles with Real Sparklines ---------- --}}
<div class="stat-grid stat-grid-4 mb-4">
    <div class="stat stat-brand">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
            Total Kas Bersama
        </div>
        <p class="stat-value">{{ \App\Support\Money::rupiah($totalSaldo) }}</p>
        <p class="stat-meta">dari {{ $assets->count() }} kas/rekening</p>
        {!! \App\Support\SvgChart::sparkline($sparklines['saldo'] ?? [], 'brand') !!}
    </div>

    <div class="stat stat-income">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i></span>
            Pemasukan Bersama
        </div>
        <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($income) }}</p>
        <p class="stat-meta">{{ $labelPeriode }}</p>
        {!! \App\Support\SvgChart::sparkline($sparklines['income'] ?? [], 'income') !!}
    </div>

    <div class="stat stat-expense">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-arrow-trend-down" aria-hidden="true"></i></span>
            Pengeluaran Bersama
        </div>
        <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($expense) }}</p>
        <p class="stat-meta">{{ $labelPeriode }}</p>
        {!! \App\Support\SvgChart::sparkline($sparklines['expense'] ?? [], 'expense') !!}
    </div>

    <div class="stat {{ $net >= 0 ? 'stat-income' : 'stat-expense' }}">
        <div class="stat-label">
            <span class="stat-icon"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
            Selisih Kas
        </div>
        <p class="stat-value {{ $net >= 0 ? 'amount-income' : 'amount-expense' }}">
            {{ \App\Support\Money::rupiah($net) }}
        </p>
        <p class="stat-meta">
            @if ($net >= 0)
                <span class="amount-income">Surplus</span>
            @else
                <span class="amount-expense">Defisit</span>
            @endif
        </p>
        {!! \App\Support\SvgChart::sparkline($sparklines['net'] ?? [], $net >= 0 ? 'income' : 'expense') !!}
    </div>
</div>

{{-- ---------- Chart Section ---------- --}}
<div class="card mb-4">
    <div class="card-head">
        <div>
            <h2 class="font-semibold">{{ in_array($chartType, ['line', 'area']) ? 'Tren Arus Kas Harian Bersama' : 'Pemasukan vs Pengeluaran Bersama' }}</h2>
            <span class="text-xs text-subtle">{{ $labelPeriode }}</span>
        </div>
        @include('partials.chart-type-switch', ['chart' => $chartType, 'idSuffix' => 'shared-main'])
    </div>
    <div class="card-body">
        <div class="chart-canvas">
            @if (in_array($chartType, ['line', 'area']) && !empty($chartArusKas))
                @include('partials.chart', [
                    'rows' => $chartArusKas,
                    'type' => $chartType,
                ])
            @else
                @include('partials.chart', [
                    'rows' => [
                        ['label' => 'Pemasukan Bersama', 'value' => (int) $income],
                        ['label' => 'Pengeluaran Bersama', 'value' => (int) $expense],
                    ],
                    'type' => $chartType === 'pie' ? 'pie' : $chartType,
                ])
            @endif
        </div>
    </div>
</div>

<div class="grid-2 mb-4">
    {{-- Category Breakdown --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Kategori Pengeluaran Bersama</h2>
            @include('partials.chart-type-switch', ['chart' => $chartType, 'idSuffix' => 'shared-kat'])
        </div>
        <div class="card-body">
            @if ($perKategori->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span>
                    <p class="empty-title">Belum Ada Pengeluaran</p>
                    <p class="empty-text">Catat pengeluaran bersama pertama untuk melihat grafik kategorinya.</p>
                </div>
            @else
                <div class="chart-canvas">
                    @include('partials.chart', [
                        'rows' => $perKategori->map(fn ($k) => ['label' => $k->name, 'value' => (int) $k->total])->all(),
                        'type' => $chartType === 'pie' ? 'pie' : $chartType,
                        'horizontal' => true,
                        'max' => 7,
                    ])
                </div>
            @endif
        </div>
    </div>

    {{-- Recent Transactions --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Transaksi Terbaru</h2>
            <a href="{{ route('shared.transactions', $book) }}" class="btn btn-ghost btn-sm">
                Lihat Semua <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="card-body">
            @if ($transaksiTerbaru->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                    <p class="empty-title">Belum Ada Transaksi</p>
                    <p class="empty-text">Mulai catat transaksi bersama dengan anggota lain.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="sr-only">Transaksi Catatan Bersama</caption>
                        <tbody>
                            @foreach ($transaksiTerbaru as $trx)
                                <tr>
                                    <td>
                                        <div class="font-semibold truncate max-150">
                                            {{ $trx->description ?: ($trx->category?->name ?? 'Tanpa kategori') }}
                                        </div>
                                        <div class="text-xs text-subtle">
                                            {{ \App\Support\Tanggal::pendek($trx->date) }} &middot; oleh <strong>{{ $trx->user?->nama_lengkap }}</strong>
                                        </div>
                                    </td>
                                    <td class="num">
                                        <span class="amount {{ $trx->type === 'income' ? 'amount-income' : 'amount-expense' }}">
                                            {{ $trx->type === 'income' ? '+' : '-' }}{{ \App\Support\Money::rupiah($trx->amount) }}
                                        </span>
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

{{-- ---------- Modal: Tambah Transaksi Bersama ---------- --}}
<div class="modal-backdrop" id="shared-trx-create" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="shared-trx-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="shared-trx-title">Catat Transaksi Bersama</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('shared.transactions.store', $book) }}">
            @csrf
            <div class="modal-body">
                <div class="grid-2 mb-3">
                    <div class="field m-0">
                        <label class="label" for="st_type">Jenis Transaksi</label>
                        <select id="st_type" name="type" class="select" required>
                            <option value="expense">Pengeluaran (Uang Keluar)</option>
                            <option value="income">Pemasukan / Iuran (Uang Masuk)</option>
                        </select>
                    </div>
                    <div class="field m-0">
                        <label class="label" for="st_amount">Nominal (Rp) <span class="text-expense">*</span></label>
                        <input type="number" id="st_amount" name="amount" class="input" min="1" step="any" required placeholder="0">
                    </div>
                </div>

                <div class="grid-2 mb-3">
                    <div class="field m-0">
                        <label class="label" for="st_date">Tanggal</label>
                        <input type="date" id="st_date" name="date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="field m-0">
                        <label class="label" for="st_asset">Aset yang Digunakan / Sumber Dana <span class="text-expense">*</span></label>
                        <select id="st_asset" name="asset_id" class="select" required>
                            @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                                <optgroup label="Aset Pribadi Anda (Saldo berkurang & masuk pengeluaran pribadi)">
                                    @foreach ($personalAssets as $pa)
                                        <option value="personal:{{ $pa->id }}">[Pribadi] {{ $pa->name }} ({{ \App\Support\Money::rupiah($pa->balance) }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if ($assets->isNotEmpty())
                                <optgroup label="Kas Catatan Bersama (Menggunakan saldo kas bersama)">
                                    @foreach ($assets as $a)
                                        <option value="shared:{{ $a->id }}">[Kas Bersama] {{ $a->name }} ({{ \App\Support\Money::rupiah($a->balance) }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                        <p class="text-xs text-muted mt-1">Pilih aset pribadi untuk mentransfer/menalangi dari dompet pribadi Anda.</p>
                    </div>
                </div>

                <div class="field mb-3">
                    <label class="label" for="st_category">Kategori</label>
                    <select id="st_category" name="category_id" class="select">
                        <option value="">Pilih Kategori (opsional)</option>
                        @foreach ($book->categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="st_desc">Keterangan Transaksi</label>
                    <input type="text" id="st_desc" name="description" class="input" placeholder="Contoh: Beli makan siang rapat, Iuran bulanan Budi">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
