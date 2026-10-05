@extends('layouts.admin')

@section('title', 'Ringkasan Platform')
@section('page-title', 'Ringkasan Platform')

@section('content')
    {{-- ---------- KPI ---------- --}}
    <div class="admin-kpi mb-4">
        <div class="stat" style="--stat-accent: var(--brand-600)">
            <div class="stat-label">Total Pengguna</div>
            <p class="stat-value">{{ number_format($statistik['totalUser']) }}</p>
            <p class="stat-meta">
                {{ number_format($statistik['userAktif']) }} aktif
                @if ($statistik['userDitunda'] > 0)
                    &middot; <span class="amount-expense">{{ $statistik['userDitunda'] }} ditunda</span>
                @endif
            </p>
        </div>

        <div class="stat" style="--stat-accent: var(--info); --stat-icon-bg: #eff6ff">
            <div class="stat-label">Admin</div>
            <p class="stat-value">{{ number_format($statistik['totalAdmin']) }}</p>
            <p class="stat-meta">Super admin + admin</p>
        </div>

        <div class="stat" style="--stat-accent: var(--income); --stat-icon-bg: var(--income-bg)">
            <div class="stat-label">Transaksi Bulan Ini</div>
            <p class="stat-value">{{ number_format($statistik['transaksiBulan']) }}</p>
            <p class="stat-meta">
                Bulan lalu {{ number_format($statistik['transaksiBulanLalu']) }}
                @if ($statistik['transaksiBulanLalu'] > 0)
                    ({{ $statistik['transaksiBulan'] >= $statistik['transaksiBulanLalu'] ? '+' : '' }}{{ round((($statistik['transaksiBulan'] - $statistik['transaksiBulanLalu']) / $statistik['transaksiBulanLalu']) * 100) }}%)
                @endif
            </p>
        </div>

        <div class="stat" style="--stat-accent: var(--brand-400)">
            <div class="stat-label">Total Transaksi</div>
            <p class="stat-value">{{ number_format($statistik['transaksi']) }}</p>
            <p class="stat-meta">{{ number_format($statistik['aset']) }} aset &middot; {{ number_format($statistik['kategori']) }} kategori</p>
        </div>

        <div class="stat" style="--stat-accent: {{ $statistik['debtLewatTempo'] > 0 ? 'var(--expense)' : 'var(--warning)' }}; --stat-icon-bg: {{ $statistik['debtLewatTempo'] > 0 ? 'var(--expense-bg)' : 'var(--warning-bg)' }}">
            <div class="stat-label">Hutang Aktif</div>
            <p class="stat-value">{{ number_format($statistik['debtAktif']) }}</p>
            <p class="stat-meta">
                @if ($statistik['debtLewatTempo'] > 0)
                    <span class="amount-expense">{{ $statistik['debtLewatTempo'] }} lewat tempo</span>
                @else
                    Semua tepat waktu
                @endif
            </p>
        </div>

        <div class="stat" style="--stat-accent: #8b5cf6; --stat-icon-bg: #f5f3ff">
            <div class="stat-label">Artikel Bantuan</div>
            <p class="stat-value">{{ number_format($statistik['artikel']) }}</p>
            <p class="stat-meta">
                @if ($statistik['artikelDraft'] > 0)
                    {{ $statistik['artikelDraft'] }} draft
                @else
                    Semua terbit
                @endif
            </p>
        </div>

        <div class="stat" style="--stat-accent: var(--info); --stat-icon-bg: #eff6ff">
            <div class="stat-label">Fitur AI Aktif</div>
            <p class="stat-value">{{ number_format($statistik['aiAktif']) }}</p>
            <p class="stat-meta">{{ number_format($statistik['telegramAktif']) }} pengguna Telegram</p>
        </div>
    </div>

    {{-- ---------- charts ---------- --}}
    <div class="grid-2 mb-4">
        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">Pendaftaran 30 Hari Terakhir</h2>
            </div>
            <div class="card-body">
                <div class="admin-chart">
                    <canvas id="chart-registrasi"
                            data-items='@json($trenUser)'></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">Transaksi 30 Hari Terakhir</h2>
            </div>
            <div class="card-body">
                <div class="admin-chart">
                    <canvas id="chart-transaksi"
                            data-items='@json($trenTransaksi)'></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="grid-2">
        {{-- ---------- top users ---------- --}}
        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Pengguna Teraktif Bulan Ini</h2></div>
            <div class="card-body">
                @if ($topUser->isEmpty())
                    <p class="text-muted text-sm">Belum ada transaksi bulan ini.</p>
                @else
                    <ul style="list-style:none;padding:0;display:grid;gap:10px">
                        @foreach ($topUser as $row)
                            <li class="flex items-center gap-3">
                                <span class="admin-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($row->user?->nama_lengkap ?? "?"), 0, 1)) }}</span>
                                <div class="flex-1" style="min-width:0">
                                    <p class="font-semibold truncate">{{ $row->user?->nama_lengkap ?? 'Akun dihapus' }}</p>
                                    <div class="progress" style="height:6px">
                                        @php $max = max(1, $topUser->max('jumlah')); @endphp
                                        <div class="progress-bar" style="width:{{ round($row->jumlah / $max * 100) }}%"></div>
                                    </div>
                                </div>
                                <span class="badge badge-brand">{{ number_format($row->jumlah) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- ---------- newest users ---------- --}}
        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">Pengguna Terbaru</h2>
                <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">
                    Kelola <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="table">
                        <caption class="sr-only">Pengguna terbaru</caption>
                        <thead>
                            <tr>
                                <th scope="col">Pengguna</th>
                                <th scope="col">Peran</th>
                                <th scope="col">Bergabung</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($userTerbaru as $u)
                                <tr>
                                    <td>
                                        <div class="admin-table-user">
                                            <span class="admin-avatar">{{ \Illuminate\Support\Str::of($u->nama_lengkap)->substr(0,1)->upper() }}</span>
                                            <div style="min-width:0">
                                                <div class="font-semibold truncate">{{ $u->nama_lengkap }}</div>
                                                <div class="text-xs text-subtle truncate">@{{ $u->username }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-pill role-{{ $u->roleEnum()->value }}">{{ $u->roleEnum()->label() }}</span>
                                    </td>
                                    <td class="text-sm">{{ \App\Support\Tanggal::pendek($u->created_at) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">Belum ada pengguna.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
    s.onload = draw;
    s.onerror = function () { /* charts are decorative */ };
    document.head.append(s);

    function draw() {
        Chart.defaults.font.family = "'Rubik', system-ui, sans-serif";
        Chart.defaults.color = '#6b7280';

        make('chart-registrasi', '#6366f1');
        make('chart-transaksi', '#059669');
    }

    function make(id, color) {
        const el = document.getElementById(id);
        if (!el) return;

        let items = [];
        try { items = JSON.parse(el.dataset.items || '[]'); } catch (e) { return; }
        if (!items.length) return;

        new Chart(el, {
            type: 'line',
            data: {
                labels: items.map(function (i) { return i.label; }),
                datasets: [{
                    label: 'Jumlah',
                    data: items.map(function (i) { return i.jumlah; }),
                    borderColor: color,
                    backgroundColor: color + '22',
                    fill: true,
                    tension: .35,
                    pointRadius: 0,
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef0f4' } },
                    x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
                },
            },
        });
    }
});
</script>
@endpush
