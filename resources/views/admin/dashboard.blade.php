@extends('layouts.admin')

@section('title', 'Ringkasan Platform')
@section('page-title', 'Ringkasan Platform')

@section('content')
    {{-- ---------- KPI ---------- --}}
    <div class="admin-kpi mb-4">
        <div class="stat stat-brand">
            <div class="stat-label">Total Pengguna</div>
            <p class="stat-value">{{ number_format($statistik['totalUser']) }}</p>
            <p class="stat-meta">
                {{ number_format($statistik['userAktif']) }} aktif
                @if ($statistik['userDitunda'] > 0)
                    &middot; <span class="amount-expense">{{ $statistik['userDitunda'] }} ditunda</span>
                @endif
            </p>
        </div>

        <div class="stat stat-info">
            <div class="stat-label">Admin</div>
            <p class="stat-value">{{ number_format($statistik['totalAdmin']) }}</p>
            <p class="stat-meta">Super admin + admin</p>
        </div>

        <div class="stat stat-income">
            <div class="stat-label">Transaksi Bulan Ini</div>
            <p class="stat-value">{{ number_format($statistik['transaksiBulan']) }}</p>
            <p class="stat-meta">
                Bulan lalu {{ number_format($statistik['transaksiBulanLalu']) }}
                @if ($statistik['transaksiBulanLalu'] > 0)
                    ({{ $statistik['transaksiBulan'] >= $statistik['transaksiBulanLalu'] ? '+' : '' }}{{ round((($statistik['transaksiBulan'] - $statistik['transaksiBulanLalu']) / $statistik['transaksiBulanLalu']) * 100) }}%)
                @endif
            </p>
        </div>

        <div class="stat stat-brand-soft">
            <div class="stat-label">Total Transaksi</div>
            <p class="stat-value">{{ number_format($statistik['transaksi']) }}</p>
            <p class="stat-meta">{{ number_format($statistik['aset']) }} aset &middot; {{ number_format($statistik['kategori']) }} kategori</p>
        </div>

        <div class="stat {{ $statistik['debtLewatTempo'] > 0 ? 'stat-expense' : 'stat-warning' }}">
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

        <div class="stat stat-violet">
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

        <div class="stat stat-info">
            <div class="stat-label">Fitur AI Aktif</div>
            <p class="stat-value">{{ number_format($statistik['aiAktif']) }}</p>
            @if (false)
                <p class="stat-meta">{{ number_format($statistik['telegramAktif']) }} pengguna Telegram</p>
            @endif
        </div>
    </div>

    {{-- ---------- charts ---------- --}}
    @php
        $chartUser = request('chart_user', request('chart', 'bar'));
        $chartTrx  = request('chart_trx', request('chart', 'bar'));
    @endphp
    <div class="grid-2 mb-4">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="font-semibold">Pendaftaran 30 Hari Terakhir</h2>
                    <span class="text-xs text-subtle">Tren pengguna baru</span>
                </div>
                @include('partials.chart-type-switch', ['chart' => $chartUser, 'paramName' => 'chart_user', 'idSuffix' => 'adm-users'])
            </div>
            <div class="card-body">
                <div class="admin-chart">
                    @include('partials.chart', [
                        'rows' => collect($trenUser)->map(fn ($r) => ['label' => $r['label'], 'value' => (int) $r['jumlah']])->all(),
                        'type' => $chartUser === 'pie' ? 'pie' : $chartUser,
                    ])
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="font-semibold">Transaksi 30 Hari Terakhir</h2>
                    <span class="text-xs text-subtle">Volume transaksi sistem</span>
                </div>
                @include('partials.chart-type-switch', ['chart' => $chartTrx, 'paramName' => 'chart_trx', 'idSuffix' => 'adm-trx'])
            </div>
            <div class="card-body">
                <div class="admin-chart">
                    @include('partials.chart', [
                        'rows' => collect($trenTransaksi)->map(fn ($r) => ['label' => $r['label'], 'value' => (int) $r['jumlah']])->all(),
                        'type' => $chartTrx === 'pie' ? 'pie' : $chartTrx,
                    ])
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
                    <ul class="list-plain">
                        @foreach ($topUser as $row)
                            <li class="flex items-center gap-3">
                                <span class="admin-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($row->user?->nama_lengkap ?? "?"), 0, 1)) }}</span>
                                <div class="flex-1 min-0">
                                    <p class="font-semibold truncate">{{ $row->user?->nama_lengkap ?? 'Akun dihapus' }}</p>
                                    <div class="progress progress-thin">
                                        @php $max = max(1, $topUser->max('jumlah')); @endphp
                                        <div class="progress-bar" data-width="{{ (int) round($row->jumlah / $max * 100) }}"></div>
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
                                            <div class="min-0">
                                                <div class="font-semibold truncate">{{ $u->nama_lengkap }}</div>
                                                <div class="text-xs text-subtle truncate">{{ '@'.$u->username }}</div>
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
