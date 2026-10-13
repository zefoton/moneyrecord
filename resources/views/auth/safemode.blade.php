@extends('layouts.guest')

@section('title', 'Safemode Admin · Mode Pemeliharaan')

@section('content')
    <div class="guest-head">
        <div class="mb-3">
            <span class="badge badge-warning">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Mode Pemeliharaan Aktif
            </span>
        </div>
        <h1 class="guest-title">Akses Darurat Safemode</h1>
        <p class="guest-subtitle">Gunakan kredensial akun Administrator untuk menonaktifkan mode pemeliharaan.</p>
    </div>

    <div class="card card-pad">
        <form method="POST" action="{{ route('safemode.login') }}" novalidate>
            @csrf

            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <div class="field">
                <label class="label" for="username">Username atau Email Admin</label>
                <input type="text" id="username" name="username" class="input"
                       value="{{ old('username') }}" required autofocus
                       autocomplete="username" inputmode="email">
            </div>

            <div class="field">
                <label class="label" for="password">Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="input"
                           required autocomplete="current-password">
                    <button type="button" class="input-affix cursor-pointer" data-toggle-password="password"
                            aria-label="Tampilkan password">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block mt-4">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Masuk Safemode
            </button>
        </form>
    </div>
@endsection
