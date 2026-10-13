@extends('layouts.guest')
@section('title', 'Status — Money Record')
@section('content')
    <div class="text-center">
        <span class="badge badge-brand">Aktif</span>
        <h1 class="guest-title mt-4">Aplikasi berjalan normal</h1>
        <p class="guest-subtitle">
            Status server Money Record: HTTP request diterima dan diproses.
        </p>
        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ route('landing') }}" class="btn btn-primary">Buka Money Record</a>
        </div>
    </div>
@endsection