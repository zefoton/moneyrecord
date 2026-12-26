<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kebijakan Privasi · Money Record</title>
    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">
    @include('partials.theme-head')

    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/app.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/shadcn.css') }}">
    
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/help.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body class="help-body">

<header class="help-topbar">
    <div class="help-topbar-inner">
        <a href="{{ auth()->check() ? route('dashboard') : route('landing') }}" class="help-brand">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Kembali</span>
        </a>
        <a href="{{ route('landing') }}" class="help-logo">
            <img src="{{ asset('logo/logo1.png') }}" alt="" width="30" height="30">
            <span>Money Record</span>
        </a>
        @include('partials.zf-nav-actions')
    </div>
</header>

<main class="help-wrap help-wrap-narrow">
    <h1 class="help-h1">Kebijakan Privasi</h1>
    <p class="help-lead">Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</p>

    <div class="alert alert-success mb-6">
        <i class="fa-solid fa-shield-halved alert-icon" aria-hidden="true"></i>
        <div>
            <strong>Ringkasan singkat:</strong> kami tidak menjual datamu, tidak menampilkan iklan,
            dan tidak mengirim detail transaksimu ke AI kecuali kamu sendiri yang mengaktifkan fitur itu.
        </div>
    </div>

    @foreach ([
        ['Data yang Kami Kumpulkan', [
            'Data akun: nama lengkap, username, email, nomor telepon (opsional), dan password terenkripsi.',
            'Data keuangan: transaksi, aset, kategori, hutang piutang, dan pengaturan anggaran yang kamu masukkan.',
            'Data teknis: alamat IP dan jenis browser untuk keperluan keamanan dan pencegahan penyalahgunaan.',
        ]],
        ['Bagaimana Data Digunakan', [
            'Data hanya digunakan untuk menyediakan layanan Money Record kepadamu.',
            'Kami tidak menjual atau menyewakan data kamu kepada pihak manapun.',
            'Kami tidak menggunakan datamu untuk iklan pihak ketiga.',
        ]],
        ['Keamanan Data', [
            'Password disimpan dalam bentuk hash bcrypt yang tidak dapat dibaca kembali.',
            'Sesi diacak ulang setiap kali kamu login untuk mencegah penggantian sesi.',
            'API key AI dan kredensial sensitif disimpan terenkripsi.',
            'HTTPS digunakan untuk semua komunikasi.',
        ]],
        ['Berbagi dengan Pihak Ketiga', [
            'Kami tidak menjual atau membagikan data pribadimu.',
            'Data bisa dibagikan kepada otoritas yang berwenang bila diwajibkan oleh hukum.',
            'Ketika kamu memakai fitur AI, ringkasan keuangan dikirim ke provider AI yang kamu pilih sendiri.',
        ]],
        ['Hak Kamu', [
            'Kamu bisa melihat dan mengubah datamu kapan saja lewat halaman Profil.',
            'Kamu bisa mengekspor data transaksi lewat fitur CSV dan PDF.',
            'Kamu bisa meminta penghapusan akun dan seluruh datamu kapan saja dengan menghubungi kami.',
        ]],
        ['Cookie', [
            'Kami menggunakan cookie sesi agar kamu tetap login.',
            'Tidak ada cookie iklan atau pelacak pihak ketiga.',
        ]],
    ] as [$heading, $lines])
        <section class="help-section">
            <h2>{{ $heading }}</h2>
            <ul>
                @foreach ($lines as $line)<li>{{ $line }}</li>@endforeach
            </ul>
        </section>
    @endforeach
</main>

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
</body>
</html>

