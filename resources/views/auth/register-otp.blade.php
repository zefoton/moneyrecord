@extends('layouts.guest')

@section('title', 'Verifikasi Pendaftaran · Money Record')

@section('content')
    <div class="guest-head">
        <h1 class="guest-title">Verifikasi Akun</h1>
        <p class="guest-subtitle">
            Kode verifikasi OTP 6 digit telah dikirimkan ke <strong>{{ $email }}</strong>. Masukkan kode untuk mengaktifkan akunmu.
        </p>
    </div>

    <div class="card card-pad">
        <form method="POST" action="{{ route('register.otp.verify') }}" novalidate>
            @csrf

            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <div class="field text-center">
                <label class="label" for="otp">Kode Verifikasi (6 Digit)</label>
                <input type="text" id="otp" name="otp" class="input text-center font-bold tracking-widest text-lg"
                       required autofocus maxlength="6" pattern="[0-9]{6}"
                       placeholder="123456" inputmode="numeric" autocomplete="one-time-code"
                       @error('otp') aria-invalid="true" @enderror>
                @error('otp')
                    <p class="field-error">{{ $message }}</p>
                @enderror
                <p class="field-hint text-xs mt-2">Kode berlaku selama 10 menit.</p>
            </div>

            {{-- Cloudflare Turnstile Bot Protection --}}
            @include('partials.turnstile')

            <button type="submit" class="btn btn-primary btn-lg btn-block mt-4">
                <i class="fa-solid fa-check" aria-hidden="true"></i> Konfirmasi Pendaftaran
            </button>
        </form>
    </div>

    <p class="auth-alt">
        Salah ketik email? <a href="{{ route('register') }}">Daftar ulang</a>
    </p>
@endsection
