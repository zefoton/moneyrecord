@extends('layouts.app')

@section('title', 'Analisis Keuangan')
@section('page-title', 'Analisis Keuangan')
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

    {{-- ---------- filter toggle & chart switcher ---------- --}}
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
        @if (request()->filled('chart'))
            <input type="hidden" name="chart" value="{{ $chartType }}">
        @endif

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
                    <option value="">Semua Aset ("Uangmu")</option>
                    @foreach ($semuaAset as $a)
                        <option value="{{ $a->id }}" @selected(($filter['asset_id'] ?? '') === $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field m-0">
                <label class="label" for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="select">
                    <option value="">Semua Kategori</option>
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
        <div class="card card-pad mb-4">
            <div class="flex items-center gap-3">
                <span class="text-warning fs-125"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
                <div>
                    <p class="font-semibold text-sm">Tidak ada transaksi pada rentang filter ini</p>
                    <p class="text-xs text-muted">Menampilkan analisis riwayat 12 bulan dan sebaran saldo aset akunmu di bawah ini.</p>
                </div>
            </div>
        </div>
    @endif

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
                        Lumayan. Coba potong pengeluaran tidak wajib supaya selisih tabunganmu lebih besar.
                    @else
                        Pengeluaranmu mendekati atau melebihi pemasukan. Pertimbangkan mengurangi pengeluaran sekunder.
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- ---------- stat tiles ---------- --}}
    <div class="stat-grid mb-4">
        <div class="stat stat-income">
            <div class="stat-label">Pemasukan Periode Ini</div>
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
            <div class="stat-label">Pengeluaran Periode Ini</div>
            <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($ringkasan['expense']) }}</p>
            <p class="stat-meta">
                Rata-rata {{ \App\Support\Money::rupiah($rataPerHari) }} / hari
            </p>
        </div>

        <div class="stat {{ $ringkasan['net'] >= 0 ? 'stat-income' : 'stat-expense' }}">
            <div class="stat-label">Selisih (Net Cashflow)</div>
            <p class="stat-value {{ $ringkasan['net'] >= 0 ? 'amount-income' : 'amount-expense' }}">
                {{ \App\Support\Money::rupiah($ringkasan['net']) }}
            </p>
            <p class="stat-meta">
                Rasio tabungan {{ round(($ringkasan['net'] / max($ringkasan['income'], 1)) * 100, 1) }}%
            </p>
        </div>

        <div class="stat stat-brand">
            <div class="stat-label">Total Saldo Terkini</div>
            <p class="stat-value">{{ \App\Support\Money::rupiah($totalSaldo) }}</p>
            <p class="stat-meta">{{ $jumlahHari }} hari dianalisis</p>
        </div>
    </div>

    {{-- ---------- 12-Month Trends: Income, Expense & Net Comparison ---------- --}}
    <div class="grid-2 mb-4">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="font-semibold">Tren Pemasukan Bulanan (12 Bulan)</h2>
                    <span class="text-xs text-subtle">Riwayat penerimaan uang 1 tahun terakhir</span>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-canvas">
                    @include('partials.chart', [
                        'rows' => $chartPemasukanBulanan,
                        'type' => $chartType,
                        'max' => 12,
                    ])
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="font-semibold">Tren Pengeluaran Bulanan (12 Bulan)</h2>
                    <span class="text-xs text-subtle">Riwayat pengeluaran 1 tahun terakhir</span>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-canvas">
                    @include('partials.chart', [
                        'rows' => $chartPengeluaranBulanan,
                        'type' => $chartType,
                        'max' => 12,
                    ])
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-head">
            <div>
                <h2 class="font-semibold">Perbandingan Arus Kas Bersih Bulanan (Net Cashflow)</h2>
                <span class="text-xs text-subtle">Pemasukan dikurangi Pengeluaran per bulan (12 bulan terakhir)</span>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-canvas">
                @include('partials.chart', [
                    'rows' => $chartNetBulanan,
                    'type' => $chartType === 'bar' ? 'area' : $chartType,
                    'max' => 12,
                ])
            </div>

            <div class="table-wrap mt-4">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Pemasukan</th>
                            <th>Pengeluaran</th>
                            <th>Arus Kas Bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($chartPerbandinganBulanan as $row)
                            @php
                                $netVal = $row['income'] - $row['expense'];
                            @endphp
                            <tr>
                                <td class="font-medium">{{ $row['label'] }}</td>
                                <td class="text-income">{{ \App\Support\Money::rupiah($row['income']) }}</td>
                                <td class="text-expense">{{ \App\Support\Money::rupiah($row['expense']) }}</td>
                                <td class="{{ $netVal >= 0 ? 'text-income' : 'text-expense' }} font-semibold">
                                    {{ $netVal >= 0 ? '+' : '' }}{{ \App\Support\Money::rupiah($netVal) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ---------- daily trend ---------- --}}
    <div class="card mb-4">
        <div class="card-head">
            <div>
                <h2 class="font-semibold">Tren Transaksi Harian (Periode Terpilih)</h2>
                <span class="text-xs text-subtle">{{ \App\Support\Tanggal::pendek($from) }} &ndash; {{ \App\Support\Tanggal::pendek($to) }}</span>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-canvas">
                @include('partials.chart', [
                    'rows' => $chartTrenHarian,
                    'type' => $chartType === 'bar' ? 'area' : $chartType,
                    'max' => 31,
                ])
            </div>
        </div>
    </div>

    {{-- ---------- category breakdown ---------- --}}
    <div class="grid-2 mb-4">
        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">Rincian Pengeluaran per Kategori</h2>
                <span class="badge badge-expense">{{ $perKategoriExpense->count() }} Kategori</span>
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
                <span class="badge badge-income">{{ $perKategoriIncome->count() }} Kategori</span>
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

    {{-- ---------- asset analysis (wealth balance & transaction distribution) ---------- --}}
    <div class="card mb-4">
        <div class="card-head">
            <div>
                <h2 class="font-semibold">Distribusi Saldo per Aset (Kekayaan)</h2>
                <span class="text-xs text-subtle">Komposisi saldo saat ini di setiap dompet &amp; rekening</span>
            </div>
            <span class="badge badge-neutral">{{ $saldoPerAset->count() }} Aset</span>
        </div>
        <div class="card-body">
            @if ($saldoPerAset->isEmpty())
                <p class="text-muted text-sm">Belum ada aset terdaftar.</p>
            @else
                <div class="chart-canvas">
                    @include('partials.chart', [
                        'rows' => $saldoPerAset->all(),
                        'type' => $chartType === 'bar' ? 'pie' : $chartType,
                        'horizontal' => true,
                        'max' => 10,
                    ])
                </div>

                <div class="table-wrap mt-4">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama Aset</th>
                                <th>Tipe</th>
                                <th>Saldo Saat Ini</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($saldoPerAset as $item)
                                <tr>
                                    <td class="font-medium">{{ $item['label'] }}</td>
                                    <td><span class="badge badge-neutral">{{ strtoupper($item['type']) }}</span></td>
                                    <td class="font-semibold">{{ \App\Support\Money::rupiah($item['balance']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="grid-2 mb-4">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="font-semibold">Pengeluaran per Aset</h2>
                    <span class="text-xs text-subtle">Aset yang digunakan berbelanja di periode ini</span>
                </div>
            </div>
            <div class="card-body">
                @if ($pengeluaranPerAset->isEmpty())
                    <p class="text-muted text-sm">Tidak ada transaksi pengeluaran pada aset di periode ini.</p>
                @else
                    <div class="chart-canvas">
                        @include('partials.chart', [
                            'rows' => $pengeluaranPerAset->all(),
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
                <div>
                    <h2 class="font-semibold">Pemasukan per Aset</h2>
                    <span class="text-xs text-subtle">Aset penampung uang masuk di periode ini</span>
                </div>
            </div>
            <div class="card-body">
                @if ($pemasukanPerAset->isEmpty())
                    <p class="text-muted text-sm">Tidak ada transaksi pemasukan pada aset di periode ini.</p>
                @else
                    <div class="chart-canvas">
                        @include('partials.chart', [
                            'rows' => $pemasukanPerAset->all(),
                            'type' => $chartType,
                            'horizontal' => true,
                            'max' => 8,
                        ])
                    </div>
                @endif
            </div>
        </div>
    </div>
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
