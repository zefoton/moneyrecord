@extends('layouts.admin')

@section('title', 'Analitik & Statistik')
@section('page-title', 'Analitik & Statistik')

@section('content')
    @php $chartType = request('chart', 'bar'); @endphp
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    {{-- ---------- Toolbar: Filter Rentang & Pilihan Grafik ---------- --}}
    <div class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <form method="GET" action="{{ route('admin.analitik.index') }}" class="flex items-center gap-2 flex-wrap">
                @if (request()->filled('chart'))
                    <input type="hidden" name="chart" value="{{ $chartType }}">
                @endif
                <label class="label mb-0" for="analytics_days"><i class="fa-solid fa-calendar-days text-muted mr-1"></i> Rentang:</label>
                <select id="analytics_days" name="days" class="select" data-on-change="submit">
                    @foreach ([7, 14, 30, 60, 90] as $option)
                        <option value="{{ $option }}" @selected($days === $option)>
                            {{ $option }} hari terakhir
                        </option>
                    @endforeach
                </select>
            </form>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs text-muted">Tipe Grafik:</span>
                @include('partials.chart-type-switch', ['chart' => $chartType])
            </div>
        </div>
    </div>

    {{-- ---------- Pengaturan Pelacakan (Collapsible) ---------- --}}
    <details class="card mb-4">
        <summary class="card-head cursor-pointer flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-sliders text-accent" aria-hidden="true"></i>
                <h2 class="font-semibold fs-100">Pengaturan Pelacakan Server-Side</h2>
            </div>
            <span class="text-xs text-muted"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i> Buka / Tutup</span>
        </summary>
        <form method="POST" action="{{ route('admin.analitik.settings') }}" class="card-body">
            @csrf
            @method('PUT')
            <label class="check-line" for="visits_enabled">
                <input type="checkbox" id="visits_enabled" name="visits_enabled" value="1"
                       @checked($trackingEnabled)>
                <span>Aktifkan pencatatan kunjungan (server-side)</span>
            </label>
            <p class="field-hint">Satu baris per tampilan halaman HTML GET publik &amp; terautentikasi — tanpa JavaScript di sisi pengunjung.</p>

            <label class="check-line mt-3" for="visits_geo">
                <input type="checkbox" id="visits_geo" name="visits_geo" value="1"
                       @checked($geoEnabled)>
                <span>Resolusi negara per pengunjung</span>
            </label>
            <p class="field-hint">Memanggil ip-api.com sekali per alamat dalam 14 hari. Biarkan mati bila tidak butuh geografi.</p>

            <div class="field mt-3">
                <label class="label" for="visits_exclude">Kecualikan alamat IP (satu per baris, dukung CIDR)</label>
                <textarea id="visits_exclude" name="visits_exclude" class="input textarea" rows="3"
                          placeholder="192.168.1.5&#10;10.0.0.0/8">{{ $excludeIps }}</textarea>
                <p class="field-hint">Kunjungan dari alamat ini tidak dicatat sama sekali (1.10.9).</p>
            </div>

            <div class="modal-foot pt-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Pengaturan
                </button>
            </div>
        </form>
    </details>

    {{-- ---------- BAGIAN 5: Ringkasan Pengunjung ---------- --}}
    <div class="admin-kpi mb-4">
        <div class="stat stat-brand">
            <div class="stat-label">Pengunjung Unik</div>
            <p class="stat-value">{{ number_format($visitors['unique']) }}</p>
            <p class="stat-meta">{{ $days }} hari terakhir</p>
        </div>
        <div class="stat stat-info">
            <div class="stat-label">Tampilan Halaman</div>
            <p class="stat-value">{{ number_format($visitors['pageviews']) }}</p>
            <p class="stat-meta">{{ $visitors['avgPerUser'] }} rata-rata / pengunjung</p>
        </div>
        <div class="stat stat-income">
            <div class="stat-label">Sesi</div>
            <p class="stat-value">{{ number_format($visitors['sessions']) }}</p>
            <p class="stat-meta">Gap 30 menit antar tampilan</p>
        </div>
        <div class="stat stat-violet">
            <div class="stat-label">Pentalan (Bounce)</div>
            <p class="stat-value">{{ $visitors['bounceRate'] }}%</p>
            <p class="stat-meta">Sesi dengan 1 tampilan</p>
        </div>
    </div>

    {{-- ---------- Modul 5: Statistik Akun ---------- --}}
    <div class="card mb-4">
        <div class="card-head"><h2 class="font-semibold">Statistik Akun</h2></div>
        <div class="card-body">
            <div class="admin-kpi">
                <div class="stat stat-brand">
                    <div class="stat-label">Total Akun</div>
                    <p class="stat-value">{{ number_format($userStats['total']) }}</p>
                    <p class="stat-meta">+{{ number_format($userStats['lastWeek']) }} dalam 7 hari</p>
                </div>
                <div class="stat stat-info">
                    <div class="stat-label">Aktif Harian (DAU)</div>
                    <p class="stat-value">{{ number_format($userStats['dau']) }}</p>
                    <p class="stat-meta">Login 24 jam terakhir</p>
                </div>
                <div class="stat stat-income">
                    <div class="stat-label">Aktif Bulanan (MAU)</div>
                    <p class="stat-value">{{ number_format($userStats['mau']) }}</p>
                    <p class="stat-meta">Rasio DAU/MAU {{ $userStats['dauMau'] }}%</p>
                </div>
                <div class="stat stat-violet">
                    <div class="stat-label">Aktif vs Pasif</div>
                    <p class="stat-value">{{ number_format($userStats['active']) }} / {{ number_format($userStats['passive']) }}</p>
                    <p class="stat-meta">Aktif = transaksi 30 hari terakhir (akun &ge; 30 hari)</p>
                </div>
            </div>

            <p class="sys-subhead text-muted mt-4 mb-2">Registrasi akun per hari &mdash; {{ $days }} hari terakhir</p>
            @include('partials.chart', ['rows' => $userStats['registrations'], 'type' => $chartType === 'pie' ? 'pie' : $chartType])
        </div>
    </div>

    {{-- ---------- Modul 5: Metrik Database ---------- --}}
    <div class="card mb-4">
        <div class="card-head"><h2 class="font-semibold">Metrik Data &amp; Database</h2></div>
        <div class="card-body">
            <div class="admin-kpi">
                @foreach ([
                    'Transaksi' => $dbStats['transactions'],
                    'Dompet / Aset' => $dbStats['assets'],
                    'Kategori' => $dbStats['categories'],
                    'Utang / Piutang' => $dbStats['debts'],
                    'Pembayaran' => $dbStats['payments'],
                ] as $label => $value)
                    <div class="stat">
                        <div class="stat-label">{{ $label }}</div>
                        <p class="stat-value">{{ number_format($value) }}</p>
                    </div>
                @endforeach
                <div class="stat stat-info">
                    <div class="stat-label">Ukuran Database</div>
                    <p class="stat-value">{{ $dbStats['sizeMB'] !== null ? $dbStats['sizeMB'].' MB' : '—' }}</p>
                    <p class="stat-meta">Data + indeks</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ---------- BAGIAN 5: Tren & Perilaku ---------- --}}
    <div class="grid-2 items-start mb-4">
        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">Tren Kunjungan Harian</h2>
            </div>
            <div class="card-body">
                @include('partials.chart', ['rows' => $trend, 'type' => $chartType === 'pie' ? 'pie' : $chartType])
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Perangkat</h2></div>
            <div class="card-body">
                @if ($devices)
                    @include('partials.chart', [
                        'rows' => array_map(
                            fn ($d) => ['label' => match ($d['device']) {
                                'mobile' => 'Ponsel', 'tablet' => 'Tablet',
                                'desktop' => 'Desktop', default => 'Lainnya',
                            }, 'value' => $d['value']],
                            $devices,
                        ),
                        'type' => $chartType === 'pie' ? 'pie' : $chartType,
                        'horizontal' => true,
                    ])
                @else
                    <p class="text-muted sys-subhead">Belum ada data.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Jam Sibuk</h2></div>
            <div class="card-body">
                {!! \App\Support\SvgChart::heatmap($hourly) !!}
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Geografi</h2></div>
            <div class="card-body">
                @if ($geo)
                    @include('partials.chart', [
                        'rows' => array_map(fn ($g) => ['label' => $g['country'], 'value' => $g['value']], $geo),
                        'type' => $chartType === 'pie' ? 'pie' : $chartType,
                        'horizontal' => true,
                    ])
                @else
                    <p class="text-muted sys-subhead">Aktifkan resolusi negara pada pengaturan pelacakan.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- ---------- Halaman terpopuler ---------- --}}
    <div class="card mb-4">
        <div class="card-head"><h2 class="font-semibold">Halaman Terpopuler</h2></div>
        <div class="card-body">
            @include('partials.chart', [
                'rows' => array_map(fn ($p) => ['label' => $p['path'], 'value' => $p['value']], $pages),
                'type' => $chartType === 'pie' ? 'pie' : $chartType,
                'horizontal' => true,
            ])
        </div>
    </div>

    {{-- ---------- BAGIAN 5: Retensi & cohort sederhana ---------- --}}
    <div class="card mb-4">
        <div class="card-head"><h2 class="font-semibold">Retensi Mingguan</h2></div>
        <div class="card-body">
            <p class="sys-subhead text-muted mb-3">
                Tiap baris = akun yang terdaftar pada minggu itu. Kolom menyatakan persentase cohort yang
                kembali aktif (terlihat di kunjungan terautentikasi) di minggu ke-0 s.d. ke-4.
            </p>

            @if ($retention)
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Minggu Daftar</th>
                                <th>Ukuran</th>
                                @for ($j = 0; $j < 5; $j++)
                                    <th>Minggu {{ $j }}</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($retention as $cohort)
                                <tr>
                                    <td>{{ $cohort['label'] }}</td>
                                    <td>{{ number_format($cohort['size']) }}</td>
                                    @foreach ($cohort['rates'] as $rate)
                                        <td>{{ $rate }}%</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted sys-subhead">Belum cukup data untuk cohort.</p>
            @endif
        </div>
    </div>

    {{-- ---------- BAGIAN 5: Laporan UTM (first-touch) ---------- --}}
    <div class="card mb-4">
        <div class="card-head"><h2 class="font-semibold">Sumber Kunjungan (UTM)</h2></div>
        <div class="card-body">
            <p class="sys-subhead text-muted mb-3">
                Kanal yang membawa akun pertama kali mendaftar (first-touch). Login berikutnya yang membawa
                <code>utm_*</code> memperbarui last-touch saja tanpa mengubah baris ini.
            </p>

            @if ($utm)
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Sumber</th>
                                <th>Medium</th>
                                <th>Kampanye</th>
                                <th>Akun</th>
                                <th>Aktif 30 hr</th>
                                <th>Memiliki Transaksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($utm as $row)
                                <tr>
                                    <td>{{ $row['source'] ?? '—' }}</td>
                                    <td>{{ $row['medium'] ?? '—' }}</td>
                                    <td>{{ $row['campaign'] ?? '—' }}</td>
                                    <td>{{ number_format($row['users']) }}</td>
                                    <td>{{ number_format($row['active']) }}</td>
                                    <td>{{ number_format($row['transactions']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted sys-subhead">Belum ada akun yang ter-attribusi UTM. Tautkan <code>?utm_source=...</code> ke tombol pendaftaran.</p>
            @endif
        </div>
    </div>
@endsection
