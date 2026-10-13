@extends('layouts.guest')

@section('title', 'Safemode Admin · Mode Pemeliharaan')

@section('content')
    <div class="guest-head">
        <div class="mb-3">
            <span class="badge badge-warning">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Mode Pemeliharaan Aktif
            </span>
        </div>
        <h1 class="guest-title">Safemode Administrator</h1>
        <p class="guest-subtitle">
            Aplikasi saat ini dikunci untuk umum. Klik tombol di bawah untuk mematikan mode perbaikan dan memulihkan akses sistem.
        </p>
    </div>

    <div class="card card-pad text-center">
        <form method="POST" action="{{ route('safemode.disable') }}">
            @csrf

            <button type="submit" class="btn btn-danger btn-lg btn-block">
                <i class="fa-solid fa-power-off" aria-hidden="true"></i> Nonaktifkan Mode Pemeliharaan
            </button>
        </form>
    </div>
@endsection
