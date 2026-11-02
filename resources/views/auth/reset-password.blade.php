@extends('layouts.guest')

@section('title', 'Buat Password Baru · Money Record')

@section('content')
    <div class="guest-head">
        <h1 class="guest-title">Buat Password Baru</h1>
        <p class="guest-subtitle">Masukkan kata sandi baru untuk akun <strong>{{ $email }}</strong>.</p>
    </div>

    <div class="card card-pad">
        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf

            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <div class="field">
                <label class="label" for="password">Password Baru</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="input"
                           required minlength="8" autocomplete="new-password"
                           @error('password') aria-invalid="true" @enderror>
                    <button type="button" class="input-affix cursor-pointer" data-toggle-password="password"
                            aria-label="Tampilkan password">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
                <p class="field-hint">Minimal 8 karakter.</p>
            </div>

            <div class="field">
                <label class="label" for="password_confirmation">Konfirmasi Password Baru</label>
                <div class="input-group">
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input"
                           required minlength="8" autocomplete="new-password">
                    <button type="button" class="input-affix cursor-pointer" data-toggle-password="password_confirmation"
                            aria-label="Tampilkan password">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Cloudflare Turnstile Bot Protection --}}
            @include('partials.turnstile')

            <button type="submit" class="btn btn-primary btn-lg btn-block mt-4">
                <i class="fa-solid fa-lock" aria-hidden="true"></i> Simpan Password Baru
            </button>
        </form>
    </div>
@endsection
