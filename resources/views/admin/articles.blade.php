@extends('layouts.admin')

@section('title', 'Artikel Bantuan')
@section('page-title', 'Artikel Bantuan')

@section('content')
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <form method="GET" class="flex gap-2 flex-wrap">
            <input type="search" name="q" class="input" style="width:auto;min-width:220px"
                   value="{{ $filter['q'] ?? '' }}" placeholder="Cari artikel…">
            <select name="group" class="select" style="width:auto">
                <option value="">Semua kategori</option>
                @foreach ($groups as $g)
                    <option value="{{ $g }}" @selected(($filter['group'] ?? '') === $g)>{{ $g }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if (array_filter($filter))
                <a href="{{ route('admin.articles.index') }}" class="btn btn-ghost btn-sm">Reset</a>
            @endif
        </form>

        <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tulis Artikel
        </a>
    </div>

    <div class="alert alert-info mb-4">
        <i class="fa-solid fa-circle-info alert-icon" aria-hidden="true"></i>
        <div>
            Artikel yang ditulis di sini langsung muncul di halaman <a href="{{ route('help.index') }}" target="_blank" rel="noopener">/help</a>.
            Artikel <strong>belum terbit</strong> hanya terlihat oleh admin.
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="font-semibold">{{ $articles->total() }} artikel</h2></div>

        @if ($articles->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-book" aria-hidden="true"></i></span>
                <p class="empty-title">Belum ada artikel</p>
                <p class="empty-text">Tulis artikel pertama untuk documentation halaman bantuan.</p>
                <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">Tulis Artikel</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Daftar artikel</caption>
                    <thead>
                        <tr>
                            <th scope="col">Judul</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Status</th>
                            <th scope="col">Oleh</th>
                            <th scope="col" class="actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($articles as $a)
                            <tr>
                                <td>
                                    <div class="font-semibold">{{ $a->title }}</div>
                                    <div class="text-xs text-subtle">
                                        /help/{{ $a->slug }} &middot; {{ count($a->sections) }} bagian &middot; ~{{ $a->readingMinutes() }} mnt
                                    </div>
                                </td>
                                <td><span class="badge badge-neutral">{{ $a->group }}</span></td>
                                <td>
                                    @if ($a->is_published)
                                        <span class="badge badge-income">Terbit</span>
                                    @else
                                        <span class="badge badge-warning">Draft</span>
                                    @endif
                                </td>
                                <td class="text-sm text-muted">{{ $a->user?->username ?? '—' }}</td>
                                <td class="actions">
                                    <a href="{{ route('help.show', $a->slug) }}" target="_blank" rel="noopener"
                                       class="btn btn-ghost btn-icon btn-sm" aria-label="Lihat">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('admin.articles.edit', $a) }}"
                                       class="btn btn-ghost btn-icon btn-sm" aria-label="Edit">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.articles.destroy', $a) }}"
                                          data-confirm="Hapus artikel &quot;{{ $a->title }}&quot;?"
                                          data-confirm-title="Hapus artikel"
                                          data-confirm-text="Ya, hapus"
                                          data-confirm-danger="true">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                aria-label="Hapus" style="color:var(--expense)">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($articles->hasPages())
                <div class="card-foot">{{ $articles->links() }}</div>
            @endif
        @endif
    </div>
@endsection
