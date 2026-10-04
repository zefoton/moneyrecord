@extends('layouts.guest')
@section('title', 'Terjadi kesalahan')
@section('content')
    <div class="text-center">
        <p class="amount" style="font-size:4rem;line-height:1;color:var(--brand-600)">429</p>
        <h1 class="guest-title mt-4">429 — ada yang bermasalah</h1>
        <p class="guest-subtitle">Coba muat ulang halaman. Kalau masalahnya berlanjut, hubungi kami.</p>
        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ auth()->check() ? route('dashboard') : route('landing') }}" class="btn btn-primary">Ke beranda</a>
        </div>
    </div>
@endsection
