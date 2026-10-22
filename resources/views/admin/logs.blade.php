@extends('layouts.admin')

@section('title', 'Log Audit & Keamanan')
@section('page-title', 'Log Audit & Keamanan')

@section('content')
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <div class="flex gap-2 flex-wrap">
            <a href="{{ route('admin.logs.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'audit'])) }}"
               class="btn btn-sm {{ $tab === 'audit' ? 'btn-primary' : 'btn-secondary' }}">
                <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                <span>Audit Admin ({{ number_format($auditCount) }})</span>
            </a>
            <a href="{{ route('admin.logs.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'security'])) }}"
               class="btn btn-sm {{ $tab === 'security' ? 'btn-primary' : 'btn-secondary' }}">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <span>Keamanan & Autentikasi ({{ number_format($securityCount) }})</span>
            </a>
        </div>
    </div>

    {{-- Filter toolbar --}}
    <form method="GET" action="{{ route('admin.logs.index') }}" class="card card-pad mb-4">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="grid-2">
            <div class="field m-0">
                <label class="label" for="log-q">Pencarian</label>
                <input type="search" id="log-q" name="q" class="input"
                       value="{{ $q }}" placeholder="Aktor, IP, username, ringkasan...">
            </div>
            <div class="field m-0">
                <label class="label" for="log-event">Jenis Tindakan / Peristiwa</label>
                <select id="log-event" name="event" class="select">
                    <option value="">Semua jenis</option>
                    @foreach ($events as $ev)
                        <option value="{{ $ev }}" @selected($filterEvent === $ev)>{{ $ev }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field m-0">
                <label class="label" for="log-from">Dari Tanggal</label>
                <input type="date" id="log-from" name="from" class="input" value="{{ $from }}">
            </div>
            <div class="field m-0">
                <label class="label" for="log-to">Sampai Tanggal</label>
                <input type="date" id="log-to" name="to" class="input" value="{{ $to }}">
            </div>
        </div>
        <div class="flex gap-2 mt-4 flex-wrap">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan Filter
            </button>
            @if ($q !== '' || $filterEvent || $from || $to)
                <a href="{{ route('admin.logs.index', ['tab' => $tab]) }}" class="btn btn-ghost btn-sm">
                    Reset Filter
                </a>
            @endif
        </div>
    </form>

    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">
                {{ $tab === 'audit' ? 'Riwayat Aktivitas Administratif' : 'Riwayat Keamanan & Autentikasi' }}
                <span class="text-xs text-muted">({{ $logs->total() }} catatan)</span>
            </h2>
        </div>
        <div class="card-body">
            @if ($logs->isEmpty())
                <div class="empty">
                    <span class="empty-icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
                    <p class="empty-title">Tidak ada catatan log ditemukan</p>
                    <p class="empty-text">Ubah kata kunci pencarian atau sesuaikan filter tanggal.</p>
                </div>
            @elseif ($tab === 'audit')
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Aktor</th>
                                <th>Tindakan</th>
                                <th>Target / Subjek</th>
                                <th>Ringkasan</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="text-xs nowrap text-muted">
                                        {{ $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '—' }}
                                    </td>
                                    <td>
                                        <div class="font-semibold">{{ $log->actor_name ?: 'Sistem' }}</div>
                                        <span class="badge badge-neutral text-xs">{{ $log->actor_role ?: 'system' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-brand">{{ $log->action }}</span>
                                    </td>
                                    <td class="text-sm">
                                        {{ $log->subject_label ?: ($log->subject_id ?: '—') }}
                                    </td>
                                    <td class="text-sm">
                                        <div>{{ $log->summary ?: '—' }}</div>
                                        @if (!empty($log->new_values) || !empty($log->old_values))
                                            <details class="text-xs text-muted mt-1">
                                                <summary class="cursor-pointer">Lihat Detail Nilai</summary>
                                                <pre class="sys-stack mt-1">{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="text-xs nowrap font-mono">
                                        {{ $log->ip ?: '127.0.0.1' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $logs->links() }}
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Pengguna / Akun</th>
                                <th>Peristiwa</th>
                                <th>Hasil</th>
                                <th>IP &amp; Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="text-xs nowrap text-muted">
                                        {{ $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '—' }}
                                    </td>
                                    <td>
                                        <div class="font-semibold">{{ $log->user_name ?: 'Tamu / Anonim' }}</div>
                                        <span class="badge badge-neutral text-xs">{{ $log->actor_role ?: 'guest' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ str_contains($log->event, 'failed') ? 'badge-expense' : 'badge-brand' }}">
                                            {{ $log->event }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($log->outcome === 'success')
                                            <span class="badge badge-income">Sukses</span>
                                        @elseif ($log->outcome === 'failed')
                                            <span class="badge badge-expense">Gagal</span>
                                        @else
                                            <span class="badge badge-neutral">{{ $log->outcome ?: 'info' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-xs">
                                        <div class="font-mono">{{ $log->ip ?: '127.0.0.1' }}</div>
                                        @if ($log->context)
                                            <div class="text-muted">{{ $log->context }}</div>
                                        @endif
                                        @if (!empty($log->meta))
                                            <details class="text-xs text-muted mt-1">
                                                <summary class="cursor-pointer">Meta</summary>
                                                <pre class="sys-stack mt-1">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </details>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
