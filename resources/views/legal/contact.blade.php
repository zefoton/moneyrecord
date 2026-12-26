<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kontak · Money Record</title>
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
    <h1 class="help-h1">Hubungi Kami</h1>
    <p class="help-lead">Punya pertanyaan, laporan bug, atau masukan? Jangan sungkan menghubungi kami.</p>

    <section class="help-section">
        <h2>Kontak</h2>
        <ul>
            <li>Email: <a href="mailto:support@zefoton.com">support@zefoton.com</a></li>
            <li>Pengembang: Zefoton Technologies</li>
        </ul>
    </section>

    <section class="help-section">
        <h2>Pertanyaan umum</h2>
        <ul>
            <li>Cek dulu <a href="{{ route('help.index') }}">halaman bantuan</a> - sebagian besar pertanyaan sudah terjawab di sana.</li>
            <li>Untuk laporan bug, siapkan langkah-langkah reproduksi dan pesan error (jika ada) agar kami lebih cepat memperbaikinya.</li>
        </ul>
    </section>

    <section class="help-section">
        <h2>Keamanan</h2>
        <ul>
            <li>Jangan pernah mengirim password atau API key kepada siapa pun, termasuk kepada kami.</li>
            <li>Kalau menemukan celah keamanan, kami menghargai laporanmu. Sampaikan detailnya lewat kontak resmi.</li>
        </ul>
    </section>
</main>

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
</body>
</html>

