@extends('layouts.guest')

@section('title', 'Masuk · Money Record')

@section('content')
    <div class="guest-head">
        <h1 class="guest-title">Selamat datang kembali</h1>
        <p class="guest-subtitle">Masuk untuk melanjutkan mencatat keuanganmu.</p>
    </div>

    <div class="card card-pad">
        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf

            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <div class="field">
                <label class="label" for="username">Username atau Email</label>
                <input type="text" id="username" name="username" class="input"
                       value="{{ old('username') }}" required autofocus
                       autocomplete="username" inputmode="email"
                       @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                @error('username')
                    <p class="field-error" id="username-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label class="label" for="password">Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="input"
                           required autocomplete="current-password"
                           @error('password') aria-invalid="true" @enderror>
                    <button type="button" class="input-affix" data-toggle-password="password"
                            aria-label="Tampilkan password" style="cursor:pointer">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="checkbox mb-4">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span class="text-sm">Ingat saya di perangkat ini</span>
            </label>

            {{-- Cloudflare Turnstile: omit entirely when not configured --}}
            @if (config('services.turnstile.site_key'))
                <div class="mb-4" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endif

            <button type="submit" class="btn btn-primary btn-lg btn-block">Masuk</button>

            <div class="auth-divider">atau</div>

            <a href="{{ route('register') }}" class="btn btn-secondary btn-block">
                Buat akun baru
            </a>
        </form>
    </div>

    <p class="auth-alt">
        <a href="{{ route('help.show', 'memulai') }}">Belum pernah pakai? Baca panduan cepat</a>
    </p>
@endsection
