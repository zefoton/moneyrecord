@extends('layouts.guest')
@section('title', 'Data belum valid')
@section('content')
    <div class="text-center">
        <p class="amount" style="font-size:4rem;line-height:1;color:var(--brand-600)">422</p>
        <h1 class="guest-title mt-4">Data belum valid</h1>
        <p class="guest-subtitle">
            Ada isian yang belum sesuai. Kembali ke formulir, perbaiki, lalu kirim lagi.
        </p>
        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('landing') }}" class="btn btn-secondary">Kembali</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('landing') }}" class="btn btn-primary">Ke beranda</a>
        </div>
    </div>
@endsection
