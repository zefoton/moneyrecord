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
                <div class="user-search-wrap">
                    <div class="flex gap-2">
                        <input type="text" id="add_username" name="username" class="input flex-1"
                               placeholder="Ketik username untuk mencari (contoh: budi, testuser, admin)"
                               autocomplete="off" required>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah
                        </button>
                    </div>
                    <div id="user-search-dropdown" class="user-search-dropdown" hidden></div>
                </div>
                <p class="text-xs text-muted mt-2">
                    Ketik username untuk mencari akun pengguna di sistem secara otomatis.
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

{{-- Undangan Menunggu Persetujuan --}}
@if (isset($pendingInvitations) && $pendingInvitations->isNotEmpty())
    <div class="card mb-4" style="border-color: rgba(249, 115, 22, 0.3);">
        <div class="card-head">
            <h2 class="font-semibold flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-brand" aria-hidden="true"></i>
                Undangan Menunggu Persetujuan ({{ $pendingInvitations->count() }})
            </h2>
        </div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengguna Diundang</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Waktu Kirim</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingInvitations as $inv)
                            <tr>
                                <td>
                                    <div class="font-semibold">{{ $inv->invitee?->nama_lengkap ?? $inv->invitee?->username ?? 'Pengguna' }}</div>
                                    <div class="text-xs text-muted">{{ $inv->invitee?->email }}</div>
                                </td>
                                <td>
                                    <code>@<span>{{ $inv->invitee?->username }}</span></code>
                                </td>
                                <td>
                                    <span class="badge badge-warning text-xs">
                                        <i class="fa-solid fa-hourglass-half mr-1"></i> Menunggu Konfirmasi
                                    </span>
                                </td>
                                <td class="text-xs text-muted">
                                    {{ \App\Support\Tanggal::pendek($inv->created_at ?? now()) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('add_username');
    const dropdown = document.getElementById('user-search-dropdown');
    if (!input || !dropdown) return;

    let timeout = null;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function hideDropdown() {
        dropdown.hidden = true;
        dropdown.innerHTML = '';
    }

    input.addEventListener('input', function () {
        clearTimeout(timeout);
        const query = input.value.trim();
        if (query.length < 1) {
            hideDropdown();
            return;
        }

        timeout = setTimeout(function () {
            fetch('{{ route('shared.search-users') }}?q=' + encodeURIComponent(query), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(users => {
                if (!Array.isArray(users) || users.length === 0) {
                    dropdown.innerHTML = '<div class="user-search-empty"><i class="fa-solid fa-circle-question mr-1" aria-hidden="true"></i> Pengguna tidak ditemukan</div>';
                    dropdown.hidden = false;
                    return;
                }

                dropdown.innerHTML = users.map(u => `
                    <div class="user-search-item" data-username="${escapeHtml(u.username)}">
                        <div>
                            <div class="font-semibold fs-100">${escapeHtml(u.nama_lengkap || u.username)}</div>
                            <div class="text-xs text-muted">@${escapeHtml(u.username)}</div>
                        </div>
                        <span class="badge badge-neutral text-xs">Pilih</span>
                    </div>
                `).join('');
                dropdown.hidden = false;
            })
            .catch(() => hideDropdown());
        }, 200);
    });

    dropdown.addEventListener('click', function (e) {
        const item = e.target.closest('.user-search-item');
        if (item && item.dataset.username) {
            input.value = item.dataset.username;
            hideDropdown();
            input.focus();
        }
    });

    document.addEventListener('click', function (e) {
        if (!input.contains(e.target) && !dropdown.contains(e.target)) {
            hideDropdown();
        }
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            hideDropdown();
        }
    });
});
</script>
@endpush
