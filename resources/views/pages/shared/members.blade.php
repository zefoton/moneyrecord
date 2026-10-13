@extends('layouts.app')

@section('title', 'Anggota · ' . $book->name)
@section('page-title', 'Anggota Catatan Bersama')
@section('page-subtitle', 'Kelola kolaborator untuk ' . $book->name)

@section('content')

@include('pages.shared.partials.shared-sidebar')

<div class="grid-2 mb-4">
    {{-- Form Tambah Anggota --}}
    <div class="card card-pad">
        <div class="flex items-center gap-2 mb-3">
            <span class="stat-icon stat-icon-sm stat-icon-brand"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
            <h2 class="font-semibold m-0">Undang Anggota Baru</h2>
        </div>
        <p class="text-sm text-muted mb-4">
            Cari pengguna berdasarkan <strong>username</strong> mereka untuk memberi akses mencatat dan melihat keuangan bersama ini. Kamu bisa mengundang anggota tanpa batas (unlimited).
        </p>

        <form method="POST" action="{{ route('shared.members.store', $book) }}">
            @csrf
            <div class="field mb-3">
                <label class="label" for="add_username">Username Pengguna <span class="text-expense">*</span></label>
                <div class="flex gap-2">
                    <input type="text" id="add_username" name="username" class="input flex-1"
                           placeholder="Ketik username (contoh: budi, testuser, admin)" required>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah
                    </button>
                </div>
                <p class="text-xs text-muted mt-2">
                    Pastikan pengguna sudah memiliki akun di sistem.
                </p>
            </div>
        </form>
    </div>

    {{-- Info Peran & Kolaborasi --}}
    <div class="card card-pad">
        <div class="flex items-center gap-2 mb-3">
            <span class="stat-icon stat-icon-sm stat-icon-brand"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
            <h2 class="font-semibold m-0">Hak Akses Anggota</h2>
        </div>
        <ul class="text-sm text-muted m-0 p-0 pl-4">
            <li class="mb-2"><strong>Pemilik (Owner):</strong> Membuat catatan bersama, dapat menambah/mengeluarkan anggota, dan mengelola seluruh transaksi.</li>
            <li class="mb-2"><strong>Anggota (Member):</strong> Dapat mencatat transaksi pemasukan & pengeluaran bersama, melihat saldo kas, dan memantau analisis keuangan.</li>
            <li>Seluruh riwayat pencatatan mencantumkan nama anggota yang melakukan input untuk transparansi penuh.</li>
        </ul>
    </div>
</div>

{{-- Daftar Anggota Saat Ini --}}
<div class="card mb-4">
    <div class="card-head">
        <h2 class="font-semibold">Daftar Kolaborator ({{ $members->count() }})</h2>
    </div>
    <div class="card-body">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Bergabung Sejak</th>
                        <th class="num">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $m)
                        @php
                            $isThisOwner = $m->id === $book->owner_id;
                        @endphp
                        <tr>
                            <td>
                                <div class="font-semibold">{{ $m->nama_lengkap }}</div>
                                <div class="text-xs text-muted">{{ $m->email }}</div>
                            </td>
                            <td>
                                <code>@<span>{{ $m->username }}</span></code>
                            </td>
                            <td>
                                <span class="badge {{ $isThisOwner ? 'badge-brand' : 'badge-neutral' }}">
                                    {{ $isThisOwner ? 'Pemilik' : 'Anggota' }}
                                </span>
                            </td>
                            <td class="text-xs text-muted">
                                {{ \App\Support\Tanggal::pendek($m->pivot->created_at ?? now()) }}
                            </td>
                            <td class="num">
                                @if (!$isThisOwner && ($isOwner || auth()->id() === $m->id))
                                    <form method="POST" action="{{ route('shared.members.destroy', [$book, $m]) }}"
                                          data-confirm="Keluarkan {{ $m->nama_lengkap }} dari Catatan Bersama ini?"
                                          data-confirm-title="Keluarkan Anggota"
                                          data-confirm-text="Ya, keluarkan"
                                          data-confirm-danger="true">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-expense" title="Keluarkan Anggota">
                                            <i class="fa-solid fa-user-minus" aria-hidden="true"></i> Keluarkan
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
