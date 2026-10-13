@extends('layouts.guest')

@section('title', 'Pendaftaran Berhasil · Money Record')

@section('content')
    <meta http-equiv="refresh" content="3;url={{ route('login') }}">

    <div class="guest-head">
        <div class="mb-3">
            <span class="badge badge-success">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Berhasil Terdaftar
            </span>
        </div>
        <h1 class="guest-title">Selamat akun kamu berhasil terdaftar, silahkan login</h1>
        <p class="guest-subtitle" id="countdown-text" data-countdown-redirect="3" data-redirect-url="{{ route('login') }}">
            Kamu akan dialihkan secara otomatis ke halaman login dalam <strong id="countdown-timer">3</strong> detik...
        </p>
    </div>

    <div class="card card-pad text-center">
        <a href="{{ route('login') }}" class="btn btn-primary btn-lg btn-block" id="btn-login-direct">
            <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Menuju ke Halaman Login
        </a>
    </div>
@endsection
