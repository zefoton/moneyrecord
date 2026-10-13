@extends('layouts.admin')

@section('title', 'Pengumuman')
@section('page-title', 'Pengumuman')

@section('content')
    <div class="flex items-center justify-between mb-4">
        <p class="text-muted">
            Pengumuman terbit tampil sebagai banner di dashboard semua pengguna.
        </p>
        <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Buat Pengumuman
        </a>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Status</th>
                        <th class="sys-right">Jendela</th>
                        <th class="sys-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $a)
                        <tr>
                            <td>
                                <div class="font-semibold">{{ $a->title }}</div>
                                <div class="text-muted sys-log-meta">
                                    Dibuat {{ \Illuminate\Support\Carbon::parse($a->created_at)->isoFormat('DD MMM YYYY') }}
                                </div>
                            </td>
                            <td>
                                @if (! $a->is_published)
                                    <span class="role-pill role-user">Draf</span>
                                @else
                                    <span class="role-pill role-admin">Terbit</span>
                                @endif
                            </td>
                            <td class="text-muted sys-right sys-nowrap-cell">
                                @if (! $a->starts_at && ! $a->ends_at)
                                    Terus-menerus
                                @else
                                    {{ $a->starts_at ? \Illuminate\Support\Carbon::parse($a->starts_at)->isoFormat('DD MMM') : '…' }}
                                    – {{ $a->ends_at ? \Illuminate\Support\Carbon::parse($a->ends_at)->isoFormat('DD MMM') : '…' }}
                                @endif
                            </td>
                            <td class="sys-right">
                                <div class="flex sys-tight sys-justify-end">
                                    <a href="{{ route('admin.announcements.edit', $a) }}"
                                       class="btn btn-ghost btn-icon btn-sm" title="Edit"
                                       aria-label="Edit {{ $a->title }}">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.announcements.destroy', $a) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm btn-danger"
                                                title="Hapus" aria-label="Hapus {{ $a->title }}"
                                                data-confirm="Hapus pengumuman &quot;{{ $a->title }}&quot;?"
                                                data-confirm-title="Hapus pengumuman"
                                                data-confirm-text="Ya, hapus"
                                                data-confirm-danger="true">
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-muted text-center py-4">Belum ada pengumuman.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $announcements->links() }}
    </div>
@endsection