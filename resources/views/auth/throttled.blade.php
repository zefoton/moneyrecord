@extends('layouts.guest')

@section('title', 'Terlalu banyak percobaan')

@section('content')
    <div class="card card-pad text-center">
        <span class="empty-icon" style="margin:0 auto 16px">
            <i class="fa-solid fa-clock" aria-hidden="true"></i>
        </span>

        <h1 class="guest-title" style="font-size:1.35rem">Terlalu banyak percobaan</h1>

        <p class="guest-subtitle mt-2">
            Demi keamanan, kami membatasi jumlah percobaan login.
            @if ($minutes > 1)
                Coba lagi dalam <strong>{{ $minutes }} menit</strong>.
            @else
                Coba lagi dalam <strong>{{ $seconds }} detik</strong>.
            @endif
        </p>

        <p class="text-sm text-muted mt-4">
            Kalau kamu lupa password, tunggu dulu batasnya habis, lalu coba lagi.
        </p>

        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ route('login') }}" class="btn btn-primary">Kembali ke login</a>
        </div>
    </div>
@endsection
