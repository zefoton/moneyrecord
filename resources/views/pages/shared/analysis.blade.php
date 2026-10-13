@extends('layouts.app')

@section('title', 'Analisis · ' . $book->name)
@section('page-title', 'Analisis Keuangan Bersama')
@section('page-subtitle', $book->name . ' · Periode ' . $labelPeriode)

@section('content')

@include('pages.shared.partials.shared-sidebar')

<div class="card card-pad mb-4">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <form method="GET" action="{{ route('shared.analysis', $book) }}" class="flex items-center gap-2 flex-wrap">
            <div class="flex items-center gap-1">
                <label for="sa_from" class="text-xs text-muted font-medium">Dari:</label>
                <input type="date" id="sa_from" name="from" value="{{ $dari->format('Y-m-d') }}"
                       class="input select-compact input-auto-sm">
            </div>
            <div class="flex items-center gap-1">
                <label for="sa_to" class="text-xs text-muted font-medium">Sampai:</label>
                <input type="date" id="sa_to" name="to" value="{{ $sampai->format('Y-m-d') }}"
                       class="input select-compact input-auto-sm">
            </div>
            <button type="submit" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan
            </button>
        </form>

        @include('partials.chart-type-switch', ['chart' => $chartType, 'idSuffix' => 'sh-analisis'])
    </div>
</div>

<div class="stat-grid mb-4">
    <div class="stat stat-income">
        <div class="stat-label">Pemasukan / Iuran</div>
        <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($income) }}</p>
        <p class="stat-meta">{{ $labelPeriode }}</p>
    </div>
    <div class="stat stat-expense">
        <div class="stat-label">Pengeluaran Kas</div>
        <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($expense) }}</p>
        <p class="stat-meta">{{ $labelPeriode }}</p>
    </div>
    <div class="stat {{ $net >= 0 ? 'stat-income' : 'stat-expense' }}">
        <div class="stat-label">Net Saldo Periode</div>
        <p class="stat-value {{ $net >= 0 ? 'amount-income' : 'amount-expense' }}">
            {{ \App\Support\Money::rupiah($net) }}
        </p>
        <p class="stat-meta">{{ $net >= 0 ? 'Surplus Kas' : 'Defisit Kas' }}</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-head">
        <div>
            <h2 class="font-semibold">Distribusi Pengeluaran per Kategori</h2>
            <span class="text-xs text-subtle">{{ $perKategori->count() }} kategori tercatat</span>
        </div>
    </div>
    <div class="card-body">
        @if ($perKategori->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span>
                <p class="empty-title">Belum Ada Data Pengeluaran</p>
                <p class="empty-text">Catat pengeluaran bersama di periode ini untuk melihat analisis distribusinya.</p>
            </div>
        @else
            <div class="chart-canvas">
                @include('partials.chart', [
                    'rows' => $perKategori->map(fn ($k) => ['label' => $k->name, 'value' => (int) $k->total])->all(),
                    'type' => $chartType === 'pie' ? 'pie' : $chartType,
                    'horizontal' => true,
                    'max' => 8,
                ])
            </div>
        @endif
    </div>
</div>

@endsection
