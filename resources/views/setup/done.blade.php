@extends('layouts.setup')

@section('title', 'Akun Siap')
@section('heading', 'Selamat, akun kamu sudah siap!')

@section('content')
    <div class="setup-done">
        <span class="setup-done-mark" aria-hidden="true">
            <i class="fa-solid fa-check"></i>
        </span>

        <p class="setup-lead">
            Semua sudah beres, {{ $nama }}. Akunmu sudah siap dipakai — kamu bisa mulai
            mencatat transaksi, mengatur anggaran, atau ngobrol sama asisten AI kapan saja.
        </p>

        <ul class="setup-summary">
            <li>
                <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                <span><strong>{{ $ringkas['aset'] }}</strong> aset</span>
            </li>
            <li>
                <i class="fa-solid fa-tags" aria-hidden="true"></i>
                <span><strong>{{ $ringkas['kategori'] }}</strong> kategori</span>
            </li>
            <li>
                <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                <span><strong>{{ $ringkas['transaksi'] }}</strong> transaksi</span>
            </li>
        </ul>
    </div>

    <form method="POST" action="{{ route('setup.finish') }}">
        @csrf
        <div class="setup-actions">
            <button type="submit" class="btn btn-primary btn-block">
                Mulai catat keuangan
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </form>
@endsection