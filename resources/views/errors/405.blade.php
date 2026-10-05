@extends('layouts.guest')
@section('title', 'Permintaan tidak diizinkan')
@section('content')
    <div class="text-center">
        <p class="amount" style="font-size:4rem;line-height:1;color:var(--brand-600)">405</p>
        <h1 class="guest-title mt-4">Permintaan tidak diizinkan</h1>
        <p class="guest-subtitle">
            Alamatnya benar, tapi cara kamu mengirimnya tidak dikenali. Kembali ke halaman sebelumnya lalu coba lagi.
        </p>
        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('landing') }}" class="btn btn-secondary">Kembali</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('landing') }}" class="btn btn-primary">Ke beranda</a>
        </div>
    </div>
@endsection
