@extends('layouts.admin')

@section('title', 'Log Aplikasi')
@section('page-title', 'Log Aplikasi')

@php
    $levelBadge = [
        'ALERT'    => 'badge-danger',
        'CRITICAL' => 'badge-danger',
        'ERROR'    => 'badge-danger',
        'WARNING'  => 'badge-warning',
        'NOTICE'   => 'badge-info',
        'INFO'     => 'badge-info',
        'DEBUG'    => 'badge-neutral',
    ];
    $levelOrder = ['ALERT' => 0, 'CRITICAL' => 1, 'ERROR' => 2, 'WARNING' => 3, 'NOTICE' => 4, 'INFO' => 5, 'DEBUG' => 6];
    $visibleLevels = array_keys(array_filter($counts ?? [], fn ($v, $k) => $k !== 'ALL' && $v > 0, ARRAY_FILTER_USE_BOTH));
    usort($visibleLevels, fn ($a, $b) => ($levelOrder[$a] ?? 99) <=> ($levelOrder[$b] ?? 99));
@endphp

@section('content')
    <div class="sys-log-layout">

        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">File Log (<code>storage/logs</code>)</h2>
            </div>
            <div class="sys-log-filelist">
                <table class="table">
                    <tbody>
                    @forelse ($files as $file)
                        <tr>
                            <td class="{{ $selected === $file['name'] ? 'sys-log-selected' : '' }}">
                                <a href="{{ route('admin.sistem.logs.view', \Illuminate\Support\Str::before($file['name'], '.log')) }}"
                                   class="{{ $selected === $file['name'] ? 'text-brand' : '' }}">
                                    {{ $file['name'] }}
                                </a>
                                <div class="text-muted sys-log-meta">
                                    {{ \App\Support\Money::bytes($file['size']) }}
                                    &middot; {{ \Illuminate\Support\Carbon::createFromTimestamp($file['modified'])->isoFormat('DD MMM, HH:mm') }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-muted">Tidak ada file <code>laravel-*.log</code>.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">
                    @if ($selected)
                        {{ $selected }}
                        <span class="badge">{{ \App\Support\Money::bytes($size ?? 0) }}</span>
                    @else
                        Isi Log
                    @endif
                </h2>
                @if ($selected)
                <div class="flex sys-tight">
                    <label class="label sys-label-inline" for="lines">Baris</label>
                    <select id="lines" name="lines" class="select sys-auto-width"
                            data-on-change="navigate"
                            data-navigate-url="{{ route('admin.sistem.logs.view', \Illuminate\Support\Str::before($selected, '.log')) }}?lines=">
                        @foreach ([200, 500, 1500, 5000] as $n)
                            <option value="{{ $n }}" @selected((int) request('lines', 500) === $n)>{{ $n }}</option>
                        @endforeach
                    </select>
                    <form method="POST" action="{{ route('admin.sistem.logs.destroy', \Illuminate\Support\Str::before($selected, '.log')) }}"
                          data-confirm="Hapus file log &quot;{{ $selected }}&quot;? Tindakan ini permanen."
                          data-confirm-title="Hapus Log"
                          data-confirm-text="Ya, hapus"
                          data-confirm-danger="true">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-danger btn-sm" aria-label="Hapus file log">
                            <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus
                        </button>
                    </form>
                </div>
                @endif
            </div>

            @if ($selected)
                <div class="card-body sys-log-filters">
                    <div class="sys-log-levels" role="group" aria-label="Filter tingkat log">
                        <a href="{{ route('admin.sistem.logs.view', \Illuminate\Support\Str::before($selected, '.log')) }}?lines={{ $lines }}"
                           class="sys-log-level {{ $level === 'ALL' ? 'is-active' : '' }}"
                           aria-pressed="{{ $level === 'ALL' ? 'true' : 'false' }}">
                            Semua <span class="sys-log-count">{{ $counts['ALL'] ?? 0 }}</span>
                        </a>
                        @foreach ($visibleLevels as $lvl)
                            <a href="{{ route('admin.sistem.logs.view', \Illuminate\Support\Str::before($selected, '.log')) }}?lines={{ $lines }}&level={{ $lvl }}&q={{ urlencode($query) }}"
                               class="sys-log-level sys-log-level-{{ strtolower($lvl) }} {{ $level === $lvl ? 'is-active' : '' }}"
                               aria-pressed="{{ $level === $lvl ? 'true' : 'false' }}">
                                {{ $lvl }} <span class="sys-log-count">{{ $counts[$lvl] ?? 0 }}</span>
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('admin.sistem.logs.view', \Illuminate\Support\Str::before($selected, '.log')) }}"
                          class="sys-log-search" role="search">
                        <input type="hidden" name="lines" value="{{ $lines }}">
                        @if ($level !== 'ALL')
                            <input type="hidden" name="level" value="{{ $level }}">
                        @endif
                        <label class="sr-only" for="log-q">Cari pesan log</label>
                        <i class="fa-solid fa-magnifying-glass header-search-icon" aria-hidden="true"></i>
                        <input type="search" id="log-q" name="q" class="input"
                               placeholder="Cari pesan, konteks, trace…" value="{{ $query }}">
                    </form>
                </div>

                <div class="card-body sys-log-entries">
                    @forelse ($entries as $entry)
                        <details class="sys-log-entry sys-log-{{ strtolower($entry['level']) }}" @if($entry['level'] === 'ALERT' || $entry['level'] === 'CRITICAL' || $entry['level'] === 'ERROR' || $entry['level'] === 'WARNING') open @endif>
                            <summary>
                                <span class="badge {{ $levelBadge[$entry['level']] ?? 'badge-neutral' }} sys-log-badge">{{ $entry['level'] }}</span>
                                <time class="sys-log-ts">{{ $entry['ts'] }}</time>
                                <span class="badge badge-neutral system-env-badge">{{ $entry['env'] }}</span>
                                <span class="sys-log-msg">{{ \Illuminate\Support\Str::limit($entry['msg'], 140) }}</span>
                            </summary>
                            <pre class="sys-log-raw">{{ $entry['raw'] }}</pre>
                        </details>
                    @empty
                        <div class="empty">
                            <span class="empty-icon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                            <p class="empty-title">Tidak ada baris yang cocok</p>
                            <p class="empty-text">Coba ubah filter tingkat atau kata kunci pencarian.</p>
                        </div>
                    @endforelse
                </div>
            @else
                <div class="card-body">
                    <p class="text-muted">Pilih file log di kiri untuk melihat isi (500 baris terakhir).</p>
                </div>
            @endif
        </div>
    </div>
@endsection