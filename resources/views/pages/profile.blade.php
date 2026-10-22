@extends('layouts.app')

@section('title', 'Profil')
@section('page-title', 'Profil')
@section('page-subtitle', 'Kelola data akun dan passwordmu')

@section('content')
    <div class="grid-2 mb-4">
        <div class="card card-pad">
            <div class="flex items-center gap-4">
                <span class="header-avatar avatar-56">
                    {{ \Illuminate\Support\Str::of($user->nama_lengkap)->substr(0, 1)->upper() }}
                </span>
                <div class="min-0">
                    <p class="font-semibold truncate">{{ $user->nama_lengkap }}</p>
                    <p class="text-sm text-muted truncate">{{ '@'.$user->username }}</p>
                </div>
            </div>

            <dl class="grid-2 mt-4 text-sm gap-14">
                <div>
                    <dt class="text-muted text-xs">Bergabung</dt>
                    <dd class="font-semibold">{{ \App\Support\Tanggal::panjang($user->created_at) }}</dd>
                </div>
                <div>
                    <dt class="text-muted text-xs">Aset</dt>
                    <dd class="font-semibold">{{ $jumlahAset }}</dd>
                </div>
                <div>
                    <dt class="text-muted text-xs">Transaksi</dt>
                    <dd class="font-semibold">{{ $jumlahTrx }}</dd>
                </div>
                <div>
                    <dt class="text-muted text-xs">Total Saldo</dt>
                    <dd class="amount">{{ \App\Support\Money::rupiah($totalSaldo) }}</dd>
                </div>
            </dl>
        </div>

        <div class="card card-pad">
            <h2 class="font-semibold mb-3">Ganti Password</h2>

            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label class="label" for="current_password">Password Lama <span class="req">*</span></label>
                    <div class="input-group">
                        <input type="password" id="current_password" name="current_password"
                               class="input @error('current_password') is-invalid @enderror"
                               required autocomplete="current-password">
                        <button type="button" class="input-affix cursor-pointer" data-toggle-password="current_password" aria-label="Tampilkan password lama">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="new_password">Password Baru <span class="req">*</span></label>
                    <div class="input-group">
                        <input type="password" id="new_password" name="password"
                               class="input @error('password') is-invalid @enderror"
                               required minlength="8" autocomplete="new-password">
                        <button type="button" class="input-affix cursor-pointer" data-toggle-password="new_password" aria-label="Tampilkan password baru">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="field-hint">Minimal 8 karakter. Gabungan huruf, angka, dan simbol lebih kuat.</p>
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="new_password_confirmation">Konfirmasi Password Baru <span class="req">*</span></label>
                    <div class="input-group">
                        <input type="password" id="new_password_confirmation" name="password_confirmation" class="input"
                               required minlength="8" autocomplete="new-password">
                        <button type="button" class="input-affix cursor-pointer" data-toggle-password="new_password_confirmation" aria-label="Tampilkan konfirmasi password">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-key" aria-hidden="true"></i> Ganti Password
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="font-semibold">Data Akun</h2></div>
        <div class="card-body">
            <form class="max-560" method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label class="label" for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="input" required
                           maxlength="50" value="{{ old('nama_lengkap', $user->nama_lengkap) }}">
                    @error('nama_lengkap')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="username">Username <span class="req">*</span></label>
                    <input type="text" id="username" name="username" class="input" required
                           maxlength="50" pattern="[a-z0-9_.\-]{3,50}"
                           value="{{ old('username', $user->username) }}">
                    <p class="field-hint">Hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.</p>
                    @error('username')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="input" required
                           maxlength="100" value="{{ old('email', $user->email) }}">
                    @error('email')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label class="label" for="no_tlpn">Nomor WhatsApp</label>
                    <input type="tel" id="no_tlpn" name="no_tlpn" class="input" maxlength="20"
                           placeholder="0812xxxxxxxx" value="{{ old('no_tlpn', $user->no_tlpn) }}">
                    @error('no_tlpn')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
@endsection
