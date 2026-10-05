@extends('layouts.admin')

@section('title', 'Kelola Akun')
@section('page-title', 'Kelola Akun')

@section('content')
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <form method="GET" class="flex gap-2 flex-wrap">
            <input type="search" name="q" class="input" style="width:auto;min-width:220px"
                   value="{{ $filter['q'] ?? '' }}" placeholder="Cari nama / username / email…">
            <select name="role" class="select" style="width:auto">
                <option value="">Semua peran</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(($filter['role'] ?? '') === $role->value)>
                        {{ $role->label() }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if (array_filter($filter))
                <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">Reset</a>
            @endif
        </form>

        <button type="button" class="btn btn-primary btn-sm" data-open-modal="user-create">
            <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Buat Akun
        </button>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="font-semibold">{{ $users->total() }} pengguna</h2></div>

        <div class="table-wrap">
            <table class="table">
                <caption class="sr-only">Daftar pengguna</caption>
                <thead>
                    <tr>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Data</th>
                        <th scope="col">Bergabung</th>
                        <th scope="col" class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr @class(['opacity-60' => $u->is_suspended])>
                            <td>
                                <div class="admin-table-user">
                                    <span class="admin-avatar">{{ \Illuminate\Support\Str::of($u->nama_lengkap)->substr(0,1)->upper() }}</span>
                                    <div style="min-width:0">
                                        <div class="font-semibold truncate">
                                            {{ $u->nama_lengkap }}
                                            @if ($u->is_suspended)
                                                <span class="badge badge-danger">Ditunda</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-subtle truncate">
                                            @{{ $u->username }} &middot; {{ $u->email }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                @if ($u->isOwner())
                                    <span class="role-pill role-superadmin">
                                        <i class="fa-solid fa-crown" aria-hidden="true"></i> Super Admin
                                    </span>
                                    <div class="owner-lock">
                                        <i class="fa-solid fa-lock" aria-hidden="true"></i> terkunci
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('admin.users.role', $u) }}"
                                          style="display:inline">
                                        @csrf @method('PUT')
                                        <select name="role" class="select" style="padding:5px 26px 5px 9px;font-size:.78rem"
                                                onchange="this.form.submit()"
                                                @disabled(! auth()->user()->isSuperAdmin())>
                                            @foreach (\App\Models\UserRole::cases() as $role)
                                                @continue($role === \App\Models\UserRole::SuperAdmin)
                                                <option value="{{ $role->value }}" @selected($u->roleEnum() === $role)>
                                                    {{ $role->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if (auth()->user()->isSuperAdmin())
                                            <noscript><button class="btn btn-sm btn-primary">Simpan</button></noscript>
                                        @endif
                                    </form>
                                @endif
                            </td>

                            <td class="text-sm text-muted" style="white-space:nowrap">
                                {{ number_format($u->transactions_count) }} trx
                                &middot; {{ number_format($u->assets_count) }} aset
                                @if ($u->debts_count > 0)
                                    &middot; {{ number_format($u->debts_count) }} utang
                                @endif
                            </td>

                            <td class="text-sm" style="white-space:nowrap">
                                {{ \App\Support\Tanggal::pendek($u->created_at) }}
                            </td>

                            <td class="actions">
                                @if (! $u->isOwner())
                                    <form method="POST" action="{{ route('admin.users.suspend', $u) }}" style="display:inline">
                                        @csrf
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                aria-label="{{ $u->is_suspended ? 'Aktifkan kembali' : 'Nonaktifkan' }} {{ $u->username }}"
                                                title="{{ $u->is_suspended ? 'Aktifkan kembali' : 'Nonaktifkan' }}">
                                            <i class="fa-solid {{ $u->is_suspended ? 'fa-play' : 'fa-ban' }}" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                    @if (auth()->user()->isSuperAdmin() && auth()->user()->id !== $u->id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}"
                                              data-confirm="Hapus akun &quot;{{ $u->username }}&quot; beserta seluruh transaksi, aset, dan utangnya? Tindakan ini tidak bisa dibatalkan."
                                              data-confirm-title="Hapus akun"
                                              data-confirm-text="Ya, hapus permanen"
                                              data-confirm-danger="true">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                    aria-label="Hapus {{ $u->username }}" style="color:var(--expense)">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <i class="fa-solid fa-lock text-subtle" title="Akun Super Admin terkunci"
                                       aria-label="Akun terkunci"></i>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted" style="padding:32px">
                            Tidak ada pengguna yang cocok.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-foot">{{ $users->links() }}</div>
        @endif
    </div>

    {{-- create user --}}
    <div class="modal-backdrop" id="user-create" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="uc-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="uc-title">Buat Akun Pengguna</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="field">
                        <label class="label" for="uc-name">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" id="uc-name" name="nama_lengkap" class="input" required maxlength="50">
                    </div>
                    <div class="field">
                        <label class="label" for="uc-username">Username <span class="req">*</span></label>
                        <input type="text" id="uc-username" name="username" class="input" required
                               maxlength="50" pattern="[a-zA-Z0-9_.\-]{3,50}">
                    </div>
                    <div class="field">
                        <label class="label" for="uc-email">Email <span class="req">*</span></label>
                        <input type="email" id="uc-email" name="email" class="input" required maxlength="100">
                    </div>
                    <div class="field">
                        <label class="label" for="uc-role">Peran <span class="req">*</span></label>
                        <select id="uc-role" name="role" class="select" required>
                            <option value="user">Pengguna</option>
                            @if (auth()->user()->isSuperAdmin())
                                <option value="admin">Admin</option>
                            @endif
                        </select>
                        @unless (auth()->user()->isSuperAdmin())
                            <p class="field-hint">Hanya Super Admin yang bisa membuat akun admin.</p>
                        @endunless
                    </div>
                    <div class="field">
                        <label class="label" for="uc-password">Password <span class="req">*</span></label>
                        <input type="text" id="uc-password" name="password" class="input" required minlength="8">
                        <p class="field-hint">Minimal 8 karakter. Sampaikan ke pengguna lewat kanal aman.</p>
                    </div>
                    <div class="field" style="margin-bottom:0">
                        <label class="label" for="uc-password2">Konfirmasi Password <span class="req">*</span></label>
                        <input type="text" id="uc-password2" name="password_confirmation" class="input" required minlength="8">
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Buat Akun</button>
                </div>
            </form>
        </div>
    </div>
@endsection
