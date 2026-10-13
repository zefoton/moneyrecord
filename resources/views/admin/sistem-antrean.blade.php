@extends('layouts.admin')

@section('title', 'Antrean Pekerjaan')
@section('page-title', 'Antrean Pekerjaan')

@section('content')
    {{-- ---------- queue status ---------- --}}
    <div class="admin-kpi mb-4">
        @forelse ($queuePending as $queue => $length)
            <div class="stat {{ $length > 0 ? 'stat-warning' : 'stat-income' }}">
                <div class="stat-label">Antrean "{{ $queue }}"</div>
                <p class="stat-value">{{ number_format($length) }}</p>
                <p class="stat-meta">{{ $length > 0 ? 'pekerjaan menunggu' : 'kosong' }}</p>
            </div>
        @empty
            <div class="stat stat-info">
                <div class="stat-label">Antrean Redis</div>
                <p class="stat-value">?</p>
                <p class="stat-meta">Redis tidak bisa dihubungi</p>
            </div>
        @endforelse

        <div class="stat {{ count($failed) > 0 ? 'stat-expense' : 'stat-income' }}">
            <div class="stat-label">Pekerjaan Gagal</div>
            <p class="stat-value">{{ number_format(count($failed)) }}</p>
            <p class="stat-meta">di tabel <code>failed_jobs</code></p>
        </div>
    </div>

    {{-- ---------- failed jobs ---------- --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">Pekerjaan Gagal</h2>
            @if (count($failed) > 0)
            <div class="flex sys-tight">
                <form method="POST" action="{{ route('admin.sistem.queue.retry') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">
                        <i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Antrekan Ulang Semua
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.sistem.queue.purge') }}"
                      data-confirm="Hapus SEMUA catatan pekerjaan gagal? Pekerjaan tidak bisa dipulihkan lagi."
                      data-confirm-title="Bersihkan Semua"
                      data-confirm-text="Ya, bersihkan"
                      data-confirm-danger="true">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost text-expense btn-sm">
                        <i class="fa-solid fa-trash" aria-hidden="true"></i> Bersihkan Semua
                    </button>
                </form>
            </div>
            @endif
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Pekerjaan</th>
                    <th>Antrean / Percobaan</th>
                    <th>Pesan Error</th>
                    <th>Gagal Pada</th>
                    <th class="sys-right">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($failed as $job)
                    <tr>
                        <td class="text-muted">{{ $job->id }}</td>
                        <td class="sys-break-cell-narrow">
                            @php
                                $payload = json_decode($job->payload ?? '{}', true) ?: [];
                            @endphp
                            <span class="text-muted">{{ $payload['displayName'] ?? 'unknown' }}</span>
                        </td>
                        <td>
                            <span class="badge">{{ $job->queue }}</span>
                            &middot; <span class="text-muted">percobaan {{ $payload['attempts'] ?? 0 }}</span>
                        </td>
                        <td class="text-muted sys-break-cell">
                            <code>{{ \Illuminate\Support\Str::limit($job->exception, 140) }}</code>
                        </td>
                        <td class="text-muted">
                            {{ \Illuminate\Support\Carbon::parse($job->failed_at)->isoFormat('DD MMM YYYY, HH:mm') }}
                        </td>
                        <td class="sys-right">
                            <div class="flex sys-tight">
                                <form class="sys-ms-auto" method="POST" action="{{ route('admin.sistem.queue.retry-one', $job->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-ghost btn-icon btn-sm" title="Antrekan ulang"
                                            aria-label="Antrekan ulang job {{ $job->id }}">
                                        <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.sistem.queue.forget', $job->id) }}"
                                      data-confirm="Hapus catatan pekerjaan gagal ID {{ $job->id }}?"
                                      data-confirm-title="Hapus Catatan"
                                      data-confirm-text="Ya, hapus"
                                      data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                            title="Hapus catatan" aria-label="Hapus catatan job {{ $job->id }}">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">Tidak ada pekerjaan gagal.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection