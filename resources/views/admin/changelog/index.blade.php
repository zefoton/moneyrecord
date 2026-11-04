@extends('layouts.admin')

@section('title', 'Kelola Catatan Rilis (Changelog)')
@section('page-title', 'Catatan Rilis (Changelog)')

@section('content')
    <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
        <p class="text-muted m-0">
            Kelola riwayat versi pembaruan aplikasi yang tampil di halaman publik <code>/changelog</code>.
        </p>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.mobile-changelog.index') }}" class="btn btn-ghost btn-sm">
                <i class="fa-solid fa-mobile-screen" aria-hidden="true"></i> Changelog Mobile
            </a>
            <a href="{{ route('admin.changelog.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Catatan Rilis Web
            </a>
        </div>
    </div>

    {{-- Switcher Tab Platform --}}
    <div class="flex items-center gap-2 mb-4 p-1 bg-surface-muted rounded-xl border border-border" style="max-width: 360px;">
        <a href="{{ route('admin.changelog.index') }}" class="flex-1 text-center py-1.5 px-3 rounded-lg text-xs font-semibold bg-surface text-brand shadow-sm border border-border transition-all">
            <i class="fa-solid fa-globe mr-1"></i> Rilis Web
        </a>
        <a href="{{ route('admin.mobile-changelog.index') }}" class="flex-1 text-center py-1.5 px-3 rounded-lg text-xs font-medium text-muted hover:text-foreground transition-all">
            <i class="fa-solid fa-mobile-screen mr-1"></i> Rilis Mobile
        </a>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Versi &amp; Judul</th>
                        <th>Badge</th>
                        <th>Tanggal Rilis</th>
                        <th>Status</th>
                        <th class="sys-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($changelogs as $item)
                        <tr>
                            <td>
                                <div class="font-semibold">{{ $item->version }} - {{ $item->title }}</div>
                                @if ($item->summary)
                                    <div class="text-xs text-muted truncate max-400">{{ $item->summary }}</div>
                                @endif
                                <div class="text-xs text-muted mt-1">
                                    {{ count($item->items ?: []) }} poin pembaruan
                                </div>
                            </td>
                            <td>
                                @if ($item->badge_label)
                                    <span class="badge {{ $item->badge_class ?: 'badge-brand' }}">{{ $item->badge_label }}</span>
                                @else
                                    <span class="text-muted text-xs">-</span>
                                @endif
                            </td>
                            <td class="text-xs text-muted sys-nowrap-cell">
                                {{ $item->release_date ? $item->release_date->format('d M Y') : '-' }}
                            </td>
                            <td>
                                @if ($item->is_published)
                                    <span class="badge badge-income">Terbit</span>
                                @else
                                    <span class="badge badge-neutral">Draf</span>
                                @endif
                            </td>
                            <td class="sys-right">
                                <div class="flex sys-tight sys-justify-end">
                                    <a href="{{ route('admin.changelog.edit', $item) }}"
                                       class="btn btn-ghost btn-icon btn-sm" title="Edit"
                                       aria-label="Edit {{ $item->version }}">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.changelog.destroy', $item) }}"
                                          data-confirm="Hapus catatan rilis &quot;{{ $item->version }}&quot;?"
                                          data-confirm-title="Hapus Catatan Rilis"
                                          data-confirm-danger="true">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                                title="Hapus" aria-label="Hapus {{ $item->version }}">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-6">
                                Belum ada catatan rilis. Klik "Tambah Catatan Rilis" untuk membuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($changelogs->hasPages())
            <div class="card-foot">
                {{ $changelogs->links() }}
            </div>
        @endif
    </div>
@endsection
