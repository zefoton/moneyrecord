@extends('layouts.admin')

@section('title', 'Kotak Masukan')
@section('page-title', 'Kotak Masukan')

@section('content')
    <form method="GET" action="{{ route('admin.feedback.index') }}" class="card mb-4 sys-feedback-filter">
        <div class="card-body sys-feedback-filter-body">
            <div class="flex sys-filter-row">
                <div class="field m-0 sys-filter-grow">
                    <label class="label" for="q">Cari pesan</label>
                    <input type="search" id="q" name="q" class="input" value="{{ $filter['q'] ?? '' }}"
                           placeholder="Isi pesan atau balasan…">
                </div>
                <div class="field m-0 sys-filter-stat">
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="select">
                        @foreach (['all' => 'Semua', 'new' => 'Baru', 'read' => 'Dibaca', 'done' => 'Selesai'] as $val => $label)
                            <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm sys-filter-btn">
                    <i class="fa-solid fa-filter" aria-hidden="true"></i> Saring
                </button>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Dari</th>
                        <th>Kategori</th>
                        <th>Pesan</th>
                        <th>Status</th>
                        <th class="sys-right">Dikirim</th>
                        <th class="sys-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $r)
                        <tr>
                            <td class="sys-nowrap-cell">
                                <div class="font-semibold">{{ $r->user?->username ?? 'Pengguna terhapus' }}</div>
                                <div class="text-muted sys-log-meta">{{ $r->category }}</div>
                            </td>
                            <td>
                                @if ($r->screenshot_path)
                                    <span class="sys-chip">
                                        <i class="fa-solid fa-image" aria-hidden="true"></i> Ada gambar
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="font-semibold sys-message-clip">{{ \Illuminate\Support\Str::limit($r->message, 80) }}</div>
                                @if ($r->status === 'new')
                                    <div class="sys-log-meta text-danger">Belum dibaca</div>
                                @elseif ($r->reply)
                                    <div class="text-muted sys-log-meta">
                                        <i class="fa-solid fa-reply" aria-hidden="true"></i>
                                        {{ \Illuminate\Support\Str::limit($r->reply, 60) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $pill = ['new' => 'role-admin', 'read' => 'role-user', 'done' => 'role-super'];
                                    $statusLabels = ['new' => 'Baru', 'read' => 'Dibaca', 'done' => 'Selesai'];
                                @endphp
                                <span class="role-pill {{ $pill[$r->status] ?? 'role-user' }}">
                                    {{ $statusLabels[$r->status] ?? ucfirst($r->status) }}
                                </span>
                            </td>
                            <td class="sys-right sys-nowrap-cell text-muted">
                                {{ \Illuminate\Support\Carbon::parse($r->created_at)->isoFormat('DD MMM YYYY') }}
                            </td>
                            <td class="sys-right">
                                <a href="{{ route('admin.feedback.show', $r) }}" class="btn btn-ghost btn-sm">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i> Buka
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted text-center py-4">Belum ada laporan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $reports->links() }}
    </div>
@endsection