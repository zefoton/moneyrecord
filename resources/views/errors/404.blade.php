@extends('layouts.guest')
@section('title', 'Halaman tidak ditemukan')
@section('content')
    <div class="text-center">
        <p class="amount" style="font-size:4rem;line-height:1;color:var(--brand-600)">404</p>
        <h1 class="guest-title mt-4">Halaman tidak ditemukan</h1>
        <p class="guest-subtitle">
            Alamat yang kamu buka tidak ada, atau sudah dipindahkan.
        </p>
        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('landing') }}" class="btn btn-secondary">Kembali</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('landing') }}" class="btn btn-primary">Ke beranda</a>
        </div>
    </div>
@endsection
