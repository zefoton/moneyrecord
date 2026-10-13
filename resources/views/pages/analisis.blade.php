@extends('layouts.app')

@section('title', 'Analisis')
@section('page-title', 'Analisis')
@section('page-subtitle', 'Pahami pola keuanganmu dari ' . \App\Support\Tanggal::pendek($from) . ' sampai ' . \App\Support\Tanggal::pendek($to))

@section('content')
    @php
        $periodeAktif = $filter['periode'] ?? 'monthly';
        $activeFilter = ($periodeAktif !== 'monthly')
            || ($filter['asset_id'] ?? '') !== ''
            || ($filter['kategori'] ?? '') !== ''
            || ($filter['from'] ?? '') !== ''
            || ($filter['to'] ?? '') !== '';
        $chartType = request('chart', 'bar');
    @endphp

    {{-- ---------- filter toggle ---------- --}}
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <button type="button" class="btn {{ $activeFilter ? 'btn-primary' : 'btn-secondary' }}"
                data-filter-target="#analisis-filters"
                aria-expanded="{{ $activeFilter ? 'true' : 'false' }}"
                aria-controls="analisis-filters">
            <i class="fa-solid fa-filter" aria-hidden="true"></i>
            Filter Analisis
            @if ($activeFilter)
                <span class="badge badge-neutral">Aktif</span>
            @endif
        </button>

        @include('partials.chart-type-switch', ['chart' => $chartType])
    </div>

    {{-- ---------- period + filters ---------- --}}
    <form method="GET" action="{{ route('analisis') }}" class="card card-pad mb-4"
          id="analisis-filters" @if(! $activeFilter) hidden @endif>
        <input type="hidden" name="periode" id="analisis-periode" value="{{ $periodeAktif }}">
        <div class="flex gap-2 mb-4 flex-wrap" role="group" aria-label="Periode analisis">
            @foreach (['monthly' => 'Bulanan', 'weekly' => 'Mingguan', 'custom' => 'Kustom'] as $val => $label)
                <button type="{{ $val === 'custom' ? 'button' : 'submit' }}"
                        data-periode-btn="{{ $val }}"
                        class="btn btn-sm {{ $periodeAktif === $val ? 'btn-primary' : 'btn-secondary' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="grid-2">
            <div class="field m-0" data-custom-only @if($periodeAktif !== 'custom') hidden @endif>
                <label class="label" for="from">Dari tanggal</label>
                <input type="date" id="from" name="from" class="input" value="{{ $filter['from'] ?? '' }}">
            </div>
            <div class="field m-0" data-custom-only @if($periodeAktif !== 'custom') hidden @endif>
                <label class="label" for="to">Sampai tanggal</label>
                <input type="date" id="to" name="to" class="input" value="{{ $filter['to'] ?? '' }}">
            </div>

            <div class="field m-0">
                <label class="label" for="asset_id">Aset</label>
                <select id="asset_id" name="asset_id" class="select">
                    <option value="">Aset terpilih ("Uangmu")</option>
                    @foreach ($semuaAset as $a)
                        <option value="{{ $a->id }}" @selected(($filter['asset_id'] ?? '') === $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field m-0">
                <label class="label" for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="select">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected(($filter['kategori'] ?? '') === $k->id)>{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex gap-2 mt-4 flex-wrap">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Terapkan Analisis
            </button>
            @if ($activeFilter)
                <a href="{{ route('analisis') }}" class="btn btn-ghost btn-sm">Reset filter</a>
            @endif
        </div>
    </form>

    @if ($ringkasan['income'] == 0 && $ringkasan['expense'] == 0)
        <div class="card">
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span>
                <p class="empty-title">Belum ada data transaksi</p>
                <p class="empty-text">
                    Catat transaksi di periode ini supaya analisisnya muncul di sini.
                </p>
                <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">Tambah Transaksi</a>
            </div>
        </div>
    @else
        {{-- ---------- health score ---------- --}}
        <div class="card card-pad mb-4">
            <div class="flex items-center gap-4 flex-wrap">
                <div>
                    <p class="section-title">Skor Kesehatan Keuangan</p>
                    <p class="amount amount-hero {{ $skor >= 70 ? 'text-income' : ($skor >= 40 ? 'text-warning' : 'text-expense') }}">
                        {{ $skor }}<span class="fs-100-400">/100</span>
                    </p>
                </div>
                <div class="flex-1 min-220">
                    <div class="progress" role="progressbar" aria-valuenow="{{ $skor }}" aria-valuemin="0" aria-valuemax="100"
                         aria-label="Skor kesehatan keuangan">
                        <div class="progress-bar {{ $skor >= 70 ? 'safe' : ($skor >= 40 ? 'warning' : 'danger') }}"
                             data-width="{{ (int) round(max(3, $skor)) }}"></div>
                    </div>
                    <p class="text-sm text-muted mt-2">
                        @if ($skor >= 70)
                            Bagus! Kamu bertahan di bawah {{ round(($ringkasan['expense'] / max($ringkasan['income'], 1)) * 100) }}% dari pemasukan. Pertahankan.
                        @elseif ($skor >= 40)
                            Lumayan. Coba potong pengeluaran tidak wajib supaya selisihnya lebih besar.
                        @else
                            Pengeluaranmu mendekati pemasukan. Pertimbangkan mengurangi pengeluaran wajib.
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- ---------- stat tiles ---------- --}}
        <div class="stat-grid mb-4">
            <div class="stat stat-income">
                <div class="stat-label">Pemasukan</div>
                <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($ringkasan['income']) }}</p>
                <p class="stat-meta">
                    Sebelumnya {{ \App\Support\Money::rupiah($sebelumnya['income']) }}
                    @if ($sebelumnya['income'] > 0)
                        ({{ $ringkasan['income'] >= $sebelumnya['income'] ? 'naik' : 'turun' }}
                        {{ abs(round((($ringkasan['income'] - $sebelumnya['income']) / $sebelumnya['income']) * 100, 1)) }}%)
                    @endif
                </p>
            </div>

            <div class="stat stat-expense">
                <div class="stat-label">Pengeluaran</div>
                <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($ringkasan['expense']) }}</p>
                <p class="stat-meta">
                    Rata-rata {{ \App\Support\Money::rupiah($rataPerHari) }} / hari
                </p>
            </div>

            <div class="stat {{ $ringkasan['net'] >= 0 ? 'stat-income' : 'stat-expense' }}">
                <div class="stat-label">Selisih</div>
                <p class="stat-value {{ $ringkasan['net'] >= 0 ? 'amount-income' : 'amount-expense' }}">
                    {{ \App\Support\Money::rupiah($ringkasan['net']) }}
                </p>
                <p class="stat-meta">
                    Rasio tabungan {{ round(($ringkasan['net'] / max($ringkasan['income'], 1)) * 100, 1) }}%
                </p>
            </div>

            <div class="stat stat-brand">
                <div class="stat-label">Total Saldo</div>
                <p class="stat-value">{{ \App\Support\Money::rupiah($totalSaldo) }}</p>
                <p class="stat-meta">{{ $jumlahHari }} hari dianalisis</p>
            </div>
        </div>

        {{-- ---------- daily trend & category breakdown ---------- --}}
        <div class="card mb-4">
            <div class="card-head">
                <div>
                    <h2 class="font-semibold">Tren Pengeluaran Harian</h2>
                    <span class="text-xs text-subtle">{{ \App\Support\Tanggal::pendek($from) }} &ndash; {{ \App\Support\Tanggal::pendek($to) }}</span>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-canvas">
                    @include('partials.chart', [
                        'rows' => collect($tren['labels'] ?? [])->map(fn ($label, $i) => [
                            'label' => $label,
                            'value' => (int) ($tren['expense'][$i] ?? 0),
                        ])->all(),
                        'type' => $chartType === 'bar' ? 'area' : $chartType,
                        'max' => 31,
                    ])
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-head">
                    <h2 class="font-semibold">Rincian Pengeluaran per Kategori</h2>
                    <span class="badge badge-expense">{{ $perKategoriExpense->count() }}</span>
                </div>
                <div class="card-body">
                    @if ($perKategoriExpense->isEmpty())
                        <p class="text-muted text-sm">Belum ada pengeluaran pada periode ini.</p>
                    @else
                        <div class="chart-canvas">
                            @include('partials.chart', [
                                'rows' => $perKategoriExpense->map(fn ($k) => ['label' => $k->name, 'value' => (int) $k->total])->all(),
                                'type' => $chartType,
                                'horizontal' => true,
                                'max' => 8,
                            ])
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2 class="font-semibold">Rincian Pemasukan per Kategori</h2>
                    <span class="badge badge-income">{{ $perKategoriIncome->count() }}</span>
                </div>
                <div class="card-body">
                    @if ($perKategoriIncome->isEmpty())
                        <p class="text-muted text-sm">Belum ada pemasukan pada periode ini.</p>
                    @else
                        <div class="chart-canvas">
                            @include('partials.chart', [
                                'rows' => $perKategoriIncome->map(fn ($k) => ['label' => $k->name, 'value' => (int) $k->total])->all(),
                                'type' => $chartType,
                                'horizontal' => true,
                                'max' => 8,
                            ])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const periodeInput = document.getElementById('analisis-periode');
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
