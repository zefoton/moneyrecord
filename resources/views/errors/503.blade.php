@extends('layouts.guest')
@section('title', 'Sedang pemeliharaan')
@section('content')
    <div class="text-center">
        <span class="empty-icon" style="margin:0 auto 16px">
            <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
        </span>
        <h1 class="guest-title mt-4">Sedang dalam pemeliharaan</h1>
        <p class="guest-subtitle">
            Kami sedang memperbarui aplikasi. Data kamu aman dan akan kembali
            dalam beberapa saat.
        </p>
        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ route('landing') }}" class="btn btn-primary">Coba lagi</a>
        </div>
    </div>
@endsection
