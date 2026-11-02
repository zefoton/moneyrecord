@extends('layouts.guest')

@section('title', 'Lupa Password · Money Record')

@section('content')
    <div class="guest-head">
        <h1 class="guest-title">Lupa Password</h1>
        <p class="guest-subtitle">Masukkan email akunmu untuk menerima kode OTP pemulihan kata sandi.</p>
    </div>

    <div class="card card-pad">
        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf

            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <div class="field">
                <label class="label" for="email">Alamat Email Terdaftar</label>
                <input type="email" id="email" name="email" class="input"
                       value="{{ old('email') }}" required autofocus
                       autocomplete="email" inputmode="email"
                       placeholder="nama@email.com"
                       @error('email') aria-invalid="true" @enderror>
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cloudflare Turnstile Bot Protection --}}
            @include('partials.turnstile')

            <button type="submit" class="btn btn-primary btn-lg btn-block mt-4">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Kode OTP
            </button>

            <div class="auth-divider">atau</div>

            <a href="{{ route('login') }}" class="btn btn-secondary btn-block">
                Kembali ke Halaman Masuk
            </a>
        </form>
    </div>
@endsection
