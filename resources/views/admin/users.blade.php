@extends('layouts.admin')

@section('title', 'Kelola Akun')
@section('page-title', 'Kelola Akun')

@section('content')
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <form method="GET" class="flex gap-2 flex-wrap">
            <input type="search" name="q" class="input input-auto"
                   value="{{ $filter['q'] ?? '' }}" placeholder="Cari nama / username / email…">
            <select name="role" class="select w-auto">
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
        <div class="card-head">
            <h2 class="font-semibold">{{ $users->total() }} pengguna</h2>
            <span class="text-xs text-muted">Aksi merusak &amp; periksa-akun hanya untuk Super Admin.</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <caption class="sr-only">Daftar pengguna</caption>
                <thead>
                    <tr>
                        <th scope="col">Pengguna</th>
                        <th scope="col">ID</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Verifikasi</th>
                        <th scope="col">Terakhir Login</th>
                        <th scope="col">Bergabung</th>
                        <th scope="col">Data</th>
                        <th scope="col" class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr @class(['opacity-60' => $u->isBlocked()])>
                            <td>
                                <div class="admin-table-user">
                                    <span class="admin-avatar">{{ \Illuminate\Support\Str::of($u->nama_lengkap)->substr(0,1)->upper() }}</span>
                                    <div class="min-0">
                                        <div class="font-semibold truncate">
                                            {{ $u->nama_lengkap }}
                                            @if ($u->isBanned())
                                                <span class="badge badge-danger" title="{{ $u->banned_reason }}">Diblokir</span>
                                            @elseif ($u->isSuspended())
                                                <span class="badge badge-danger" title="{{ $u->suspension_reason }}">Disuspen</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-subtle truncate">
                                            {{ $u->username }} &middot; {{ $u->email }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <button type="button" class="user-id-copy" data-copy-user-id="{{ $u->id }}"
                                        data-user-id-value="{{ $u->id }}"
                                        title="Salin ID (UUID v7)">
                                    <code>{{ \Illuminate\Support\Str::limit($u->id, 13, '…') }}</code>
                                    <i class="fa-solid fa-copy text-subtle" aria-hidden="true"></i>
                                </button>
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
                                    <form class="inline" method="POST" action="{{ route('admin.users.role', $u, false) }}">
                                        @csrf @method('PUT')
                                        <select name="role" class="select badge-chip"
                                                data-on-change="submit"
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

                            <td class="text-sm nowrap">
                                @if ($u->email_verified_at)
                                    <span class="badge badge-success" title="Terverifikasi {{ \App\Support\Tanggal::panjang($u->email_verified_at) }}">
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Ya
                                    </span>
                                @else
                                    <span class="badge badge-neutral">Belum</span>
                                @endif
                            </td>

                            <td class="text-sm nowrap text-muted">
                                {{ $u->last_login_at ? $u->last_login_at->format('d M Y, H:i') : 'Belum pernah' }}
                            </td>

                            <td class="text-sm nowrap">
                                {{ \App\Support\Tanggal::pendek($u->created_at) }}
                            </td>

                            <td class="text-sm text-muted nowrap" title="transaksi · aset · utang-piutang">
                                <button type="button" class="btn-link text-xs text-brand font-semibold cursor-pointer"
                                        data-view-transactions
                                        data-trx-url="{{ route('admin.users.transactions', $u, false) }}"
                                        data-user-username="{{ $u->username }}"
                                        title="Klik untuk lihat transaksi {{ $u->username }}">
                                    <i class="fa-solid fa-receipt" aria-hidden="true"></i> {{ number_format($u->transactions_count) }} trx
                                </button>
                                &middot; {{ number_format($u->assets_count) }} aset
                                @if ($u->debts_count > 0)
                                    &middot; {{ number_format($u->debts_count) }} utang
                                @endif
                            </td>

                            <td class="actions">
                                @if ($u->isOwner())
                                    <i class="fa-solid fa-lock text-subtle" title="Akun Super Admin terkunci"
                                       aria-label="Akun terkunci"></i>
                                @else
                                    <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                            data-edit-user data-user-url="{{ route('admin.users.update', $u, false) }}"
                                            data-user-nama="{{ $u->nama_lengkap }}"
                                            data-user-username="{{ $u->username }}"
                                            data-user-email="{{ $u->email }}"
                                            data-user-tlpn="{{ $u->no_tlpn }}"
                                            data-user-role="{{ $u->roleEnum()->value }}"
                                            aria-label="Edit {{ $u->username }}" title="Edit akun">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </button>

                                    @if ($u->isBanned())
                                        <form method="POST" action="{{ route('admin.users.unban', $u, false) }}"
                                              data-confirm="Cabut blokir permanen untuk &quot;{{ $u->username }}&quot;?"
                                              data-confirm-title="Cabut blokir"
                                              data-confirm-text="Ya, cabut blokir">
                                            @csrf
                                            <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                    aria-label="Cabut blokir {{ $u->username }}" title="Cabut blokir">
                                                <i class="fa-solid fa-unlock text-success" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @elseif ($u->isSuspended())
                                        <form method="POST" action="{{ route('admin.users.unsuspend', $u, false) }}"
                                              data-confirm="Aktifkan kembali &quot;{{ $u->username }}&quot;?"
                                              data-confirm-title="Cabut suspen"
                                              data-confirm-text="Ya, aktifkan">
                                            @csrf
                                            <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                    aria-label="Aktifkan kembali {{ $u->username }}" title="Cabut suspen">
                                                <i class="fa-solid fa-play text-success" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                                data-open-suspend data-user-url="{{ route('admin.users.suspend', $u, false) }}"
                                                data-user-username="{{ $u->username }}"
                                                aria-label="Suspen {{ $u->username }}" title="Suspen sementara">
                                            <i class="fa-solid fa-pause" aria-hidden="true"></i>
                                        </button>
                                        @if (auth()->user()->isSuperAdmin())
                                            <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                                    data-open-ban data-user-url="{{ route('admin.users.ban', $u, false) }}"
                                                    data-user-username="{{ $u->username }}"
                                                    aria-label="Blokir {{ $u->username }}" title="Blokir permanen">
                                                <i class="fa-solid fa-ban text-expense" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    @endif

                                    <form method="POST" action="{{ route('admin.users.logout', $u, false) }}"
                                          data-confirm="Akhiri semua sesi aktif &quot;{{ $u->username }}&quot;? User akan diminta masuk lagi."
                                          data-confirm-title="Akhiri sesi"
                                          data-confirm-text="Ya, akhiri sesi">
                                        @csrf
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                aria-label="Akhiri sesi {{ $u->username }}" title="Akhiri semua sesi">
                                            <i class="fa-solid fa-right-from-bracket text-warning" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                    @if (auth()->user()->isSuperAdmin())
                                        <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                                data-open-reset data-user-url="{{ route('admin.users.reset-password', $u, false) }}"
                                                data-user-username="{{ $u->username }}"
                                                aria-label="Reset password {{ $u->username }}" title="Reset password">
                                            <i class="fa-solid fa-key" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                                data-view-transactions
                                                data-trx-url="{{ route('admin.users.transactions', $u, false) }}"
                                                data-user-username="{{ $u->username }}"
                                                aria-label="Lihat transaksi {{ $u->username }}" title="Lihat transaksi {{ $u->username }}">
                                            <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                                data-open-impersonate data-user-url="{{ route('admin.users.impersonate', $u, false) }}"
                                                data-user-username="{{ $u->username }}"
                                                aria-label="Masuk sebagai {{ $u->username }}" title="Periksa sebagai user ini">
                                            <i class="fa-solid fa-user-secret" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="btn btn-ghost btn-icon btn-sm text-expense"
                                                data-open-delete data-user-url="{{ route('admin.users.destroy', $u, false) }}"
                                                data-user-username="{{ $u->username }}"
                                                data-user-nama="{{ $u->nama_lengkap }}"
                                                aria-label="Hapus {{ $u->username }}" title="Hapus permanen">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted p-32">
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
            <form method="POST" action="{{ route('admin.users.store', [], false) }}">
                @csrf
                <div class="modal-body">
                    <div class="field">
                        <label class="label" for="uc-name">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" id="uc-name" name="nama_lengkap" class="input" required maxlength="50">
                    </div>
                    <div class="field">
                        <label class="label" for="uc-username">Username <span class="req">*</span></label>
                        <input type="text" id="uc-username" name="username" class="input" required
                               maxlength="50" pattern="[a-z0-9_.\-]{3,50}" placeholder="huruf kecil, angka, _, -, .">
                        <p class="field-hint">Hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.</p>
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
                    <div class="field mb-0">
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

    {{-- edit user --}}
    <div class="modal-backdrop" id="user-edit" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ue-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="ue-title">Edit Akun</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="user-edit-form">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="field">
                        <label class="label" for="ue-name">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" id="ue-name" name="nama_lengkap" class="input" required maxlength="50">
                    </div>
                    <div class="field">
                        <label class="label" for="ue-username">Username <span class="req">*</span></label>
                        <input type="text" id="ue-username" name="username" class="input" required
                               maxlength="50" pattern="[a-z0-9_.\-]{3,50}">
                        <p class="field-hint">Hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.</p>
                    </div>
                    <div class="field">
                        <label class="label" for="ue-email">Email <span class="req">*</span></label>
                        <input type="email" id="ue-email" name="email" class="input" required maxlength="100">
                    </div>
                    <div class="field">
                        <label class="label" for="ue-tlpn">No. Telepon</label>
                        <input type="text" id="ue-tlpn" name="no_tlpn" class="input" maxlength="20">
                    </div>
                    @if (auth()->user()->isSuperAdmin())
                        <div class="field mb-0">
                            <label class="label" for="ue-role">Peran <span class="req">*</span></label>
                            <select id="ue-role" name="role" class="select">
                                <option value="user">Pengguna</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    @endif
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- suspend user --}}
    <div class="modal-backdrop" id="user-suspend" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="us-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="us-title">Suspen Akun</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="user-suspend-form">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning mb-4">
                        <i class="fa-solid fa-triangle-exclamation alert-icon" aria-hidden="true"></i>
                        <div>Akun <strong id="us-username"></strong> langsung logout dari semua perangkat dan tidak bisa
                            masuk sampai suspen dicabut atau tanggal berakhir.</div>
                    </div>
                    <div class="field">
                        <label class="label" for="us-reason">Alasan <span class="req">*</span></label>
                        <input type="text" id="us-reason" name="reason" class="input" required maxlength="200"
                               placeholder="Alasan (dicatat di catatan keamanan)">
                    </div>
                    <div class="field mb-0">
                        <label class="label" for="us-until">Sampai tanggal <span class="text-muted">(opsional)</span></label>
                        <input type="date" id="us-until" name="until" class="input">
                        <p class="field-hint">Kosongkan untuk suspen tanpa batas waktu.</p>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Suspen Akun</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ban user --}}
    <div class="modal-backdrop" id="user-ban" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ub-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="ub-title">Blokir Permanen</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="user-ban-form">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-danger mb-4">
                        <i class="fa-solid fa-ban alert-icon" aria-hidden="true"></i>
                        <div>Aksi permanen untuk <strong id="ub-username"></strong> — hanya Super Admin yang bisa
                            mencabutnya. Semua sesi diakhiri segera.</div>
                    </div>
                    <div class="field mb-0">
                        <label class="label" for="ub-reason">Alasan <span class="req">*</span></label>
                        <input type="text" id="ub-reason" name="reason" class="input" required maxlength="200"
                               placeholder="Alasan (dicatat di catatan keamanan)">
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-danger">Blokir Permanen</button>
                </div>
            </form>
        </div>
    </div>

    {{-- reset password --}}
    <div class="modal-backdrop" id="user-reset" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ur-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="ur-title">Reset Password</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="user-reset-form">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning mb-4">
                        <i class="fa-solid fa-key alert-icon" aria-hidden="true"></i>
                        <div>Password baru untuk <strong id="ur-username"></strong>. User logout dari semua perangkat
                            begitu password diganti.</div>
                    </div>
                    <div class="field">
                        <label class="label" for="ur-password">Password Baru <span class="req">*</span></label>
                        <input type="text" id="ur-password" name="password" class="input" required minlength="8">
                        <p class="field-hint">Minimal 8 karakter. Sampaikan lewat kanal aman.</p>
                    </div>
                    <div class="field mb-0">
                        <label class="label" for="ur-password2">Konfirmasi Password Baru <span class="req">*</span></label>
                        <input type="text" id="ur-password2" name="password_confirmation" class="input" required minlength="8">
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Ganti Password</button>
                </div>
            </form>
        </div>
    </div>

    {{-- delete user (two-step) --}}
    <div class="modal-backdrop" id="user-delete" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ud-title">
            <div class="modal-head">
                <h2 class="font-semibold text-expense" id="ud-title">Hapus Akun Permanen</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="user-delete-form">
                @csrf @method('DELETE')
                <div class="modal-body">
                    <div class="alert alert-danger mb-4">
                        <i class="fa-solid fa-triangle-exclamation alert-icon" aria-hidden="true"></i>
                        <div>
                            <strong id="ud-username"></strong> beserta <strong>seluruh</strong> transaksi, aset,
                            kategori, utang-piutang, kontak, pengaturan AI, dan riwayat keamanannya akan
                            dihapus <b>tanpa bisa dikembalikan</b>. Backup dianjurkan sebelum melanjutkan.
                        </div>
                    </div>
                    <div class="field mb-0">
                        <label class="label">Ketik username untuk konfirmasi</label>
                        <input type="text" id="ud-confirm" name="confirm" class="input" required
                               autocomplete="off" placeholder="Ketik username pengguna">
                        <p class="field-hint">Tombol hapus aktif hanya jika tulisan tepat.</p>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-danger" id="ud-submit" disabled>Hapus Permanen</button>
                </div>
            </form>
        </div>
    </div>

    {{-- impersonate confirm --}}
    <div class="modal-backdrop" id="user-impersonate" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ui-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="ui-title">Periksa sebagai Pengguna</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="user-impersonate-form">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning mb-4">
                        <i class="fa-solid fa-user-secret alert-icon" aria-hidden="true"></i>
                        <div>
                            Kamu akan masuk sebagai <strong id="ui-username"></strong>. Semua tindakan
                            selama sesi ini tercatat atas nama akun tersebut. Daftar kembali ke panel admin
                            lewat banner oranye di puncak layar.
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Masuk sebagai Pengguna</button>
                </div>
            </form>
        </div>
    </div>

    {{-- user transactions quick-view modal --}}
    <div class="modal-backdrop" id="user-transactions-modal" hidden>
        <div class="modal modal-lg" role="dialog" aria-modal="true" aria-labelledby="utx-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="utx-title">Transaksi Pengguna</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="utx-loader" class="text-center py-6">
                    <i class="fa-solid fa-spinner fa-spin text-2xl text-brand"></i>
                    <p class="text-sm text-muted mt-2">Memuat transaksi...</p>
                </div>
                <div id="utx-content" hidden>
                    <div class="stat-grid mb-4" id="utx-stats">
                        <div class="stat stat-brand">
                            <div class="stat-label">Total Saldo</div>
                            <p class="stat-value text-base" id="utx-stat-saldo">Rp 0</p>
                        </div>
                        <div class="stat stat-income">
                            <div class="stat-label">Total Pemasukan</div>
                            <p class="stat-value text-base" id="utx-stat-income">Rp 0</p>
                        </div>
                        <div class="stat stat-expense">
                            <div class="stat-label">Total Pengeluaran</div>
                            <p class="stat-value text-base" id="utx-stat-expense">Rp 0</p>
                        </div>
                    </div>
                    <div class="table-wrap max-h-96 overflow-y-auto">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Keterangan / Kategori</th>
                                    <th>Aset</th>
                                    <th class="num">Nominal</th>
                                </tr>
                            </thead>
                            <tbody id="utx-table-body">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Tutup</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    function openModal(id) {
        window.MoneyRecord.openModal(document.getElementById(id));
    }

    function setFormAction(formId, url) {
        if (window.location.protocol === 'https:' && url && url.indexOf('http://') === 0) {
            url = 'https://' + url.slice(7);
        }
        document.getElementById(formId).action = url;
    }

    document.addEventListener('click', function (e) {
        var btn;

        btn = e.target.closest('[data-edit-user]');
        if (btn) {
            setFormAction('user-edit-form', btn.dataset.userUrl);
            document.getElementById('ue-name').value = btn.dataset.userNama || '';
            document.getElementById('ue-username').value = btn.dataset.userUsername || '';
            document.getElementById('ue-email').value = btn.dataset.userEmail || '';
            document.getElementById('ue-tlpn').value = btn.dataset.userTlpn || '';
            var role = document.getElementById('ue-role');
            if (role) role.value = btn.dataset.userRole || 'user';
            openModal('user-edit');
            return;
        }

        btn = e.target.closest('[data-open-suspend]');
        if (btn) {
            setFormAction('user-suspend-form', btn.dataset.userUrl);
            document.getElementById('us-username').textContent = btn.dataset.userUsername || '';
            document.getElementById('us-reason').value = '';
            document.getElementById('us-until').value = '';
            openModal('user-suspend');
            return;
        }

        btn = e.target.closest('[data-open-ban]');
        if (btn) {
            setFormAction('user-ban-form', btn.dataset.userUrl);
            document.getElementById('ub-username').textContent = btn.dataset.userUsername || '';
            document.getElementById('ub-reason').value = '';
            openModal('user-ban');
            return;
        }

        btn = e.target.closest('[data-open-reset]');
        if (btn) {
            setFormAction('user-reset-form', btn.dataset.userUrl);
            document.getElementById('ur-username').textContent = btn.dataset.userUsername || '';
            document.getElementById('ur-password').value = '';
            document.getElementById('ur-password2').value = '';
            openModal('user-reset');
            return;
        }

        btn = e.target.closest('[data-open-delete]');
        if (btn) {
            setFormAction('user-delete-form', btn.dataset.userUrl);
            document.getElementById('user-delete').dataset.targetUsername = btn.dataset.userUsername || '';
            document.getElementById('ud-username').textContent =
                (btn.dataset.userNama || btn.dataset.userUsername || '') + ' (@' + (btn.dataset.userUsername || '') + ')';
            document.getElementById('ud-confirm').value = '';
            document.getElementById('ud-submit').disabled = true;
            openModal('user-delete');
            return;
        }

        btn = e.target.closest('[data-view-transactions]');
        if (btn) {
            var url = btn.dataset.trxUrl;
            var username = btn.dataset.userUsername || '';
            document.getElementById('utx-title').textContent = 'Transaksi: ' + username;
            document.getElementById('utx-loader').hidden = false;
            document.getElementById('utx-content').hidden = true;
            openModal('user-transactions-modal');

            fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    document.getElementById('utx-loader').hidden = true;
                    document.getElementById('utx-content').hidden = false;
                    if (data.ok) {
                        document.getElementById('utx-stat-saldo').textContent = data.user.total_saldo;
                        document.getElementById('utx-stat-income').textContent = data.user.total_income;
                        document.getElementById('utx-stat-expense').textContent = data.user.total_expense;

                        var tbody = document.getElementById('utx-table-body');
                        if (!data.transactions.length) {
                            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Belum ada transaksi yang tercatat</td></tr>';
                        } else {
                            tbody.innerHTML = data.transactions.map(function (t) {
                                var amountClass = t.type === 'income' ? 'amount-income' : (t.type === 'expense' ? 'amount-expense' : '');
                                var sign = t.type === 'income' ? '+' : (t.type === 'expense' ? '-' : '');
                                return '<tr>' +
                                    '<td class="text-xs nowrap text-muted">' + t.date + '</td>' +
                                    '<td><div class="font-semibold">' + (window.MoneyRecord?.escape ? window.MoneyRecord.escape(t.description) : t.description) + '</div><div class="text-xs text-muted">' + (window.MoneyRecord?.escape ? window.MoneyRecord.escape(t.category) : t.category) + '</div></td>' +
                                    '<td class="text-xs text-muted">' + (window.MoneyRecord?.escape ? window.MoneyRecord.escape(t.asset) : t.asset) + '</td>' +
                                    '<td class="num font-semibold"><span class="' + amountClass + '">' + sign + t.amount + '</span></td>' +
                                '</tr>';
                            }).join('');
                        }
                    }
                })
                .catch(function () {
                    document.getElementById('utx-loader').hidden = true;
                    document.getElementById('utx-content').hidden = false;
                    document.getElementById('utx-table-body').innerHTML = '<tr><td colspan="4" class="text-center text-expense py-4">Gagal memuat transaksi</td></tr>';
                });
            return;
        }

        btn = e.target.closest('[data-open-impersonate]');
        if (btn) {
            setFormAction('user-impersonate-form', btn.dataset.userUrl);
            document.getElementById('ui-username').textContent = btn.dataset.userUsername || '';
            openModal('user-impersonate');
            return;
        }

        btn = e.target.closest('[data-copy-user-id]');
        if (btn) {
            var value = btn.dataset.userIdValue || '';
            if (navigator.clipboard && value) {
                navigator.clipboard.writeText(value).then(function () {
                    window.MoneyRecord.toast('ID pengguna disalin', 'success');
                });
            } else {
                window.MoneyRecord.toast('ID pengguna: ' + value, 'info');
            }
        }
    });

    // Two-step delete: the confirm button only enables when the typed username
    // is exact. Case-sensitive on purpose — a copy-paste of the username is
    // the cheapest guard against fat-finger removal.
    document.getElementById('ud-confirm').addEventListener('input', function () {
        var modal = document.getElementById('user-delete');
        document.getElementById('ud-submit').disabled = this.value !== modal.dataset.targetUsername;
    });
});
</script>
@endpush