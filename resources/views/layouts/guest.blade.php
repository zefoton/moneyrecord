<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Money Record')</title>

    @include('partials.theme-head')
    @include('partials.seo-head')

    <meta name="theme-color" content="#000000">
    <meta name="color-scheme" content="dark">

    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('logo/logo-192.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">

    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/app.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/shadcn.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/guest.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&family=Inter:wght@400;500;600&display=swap">
</head>
<body class="guest-body">
    <div class="guest-split">
        <aside class="guest-brand">
            <div class="guest-brand-inner">
                <img src="{{ asset('logo/logo1.png') }}" alt="Money Record" class="guest-logo" width="72" height="72">
                <h1 class="guest-brand-title">Money Record</h1>
                <p class="guest-brand-text">
                    Catat pemasukan, pengeluaran, aset, dan hutang piutangmu — dengan bantuan asisten AI.
                </p>

                <ul class="guest-features">
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Gratis, tanpa kartu kredit</li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Jalan di HP seperti aplikasi biasa</li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Data tersimpan di server kamu sendiri</li>
                </ul>
            </div>
        </aside>

        <main class="guest-main">
            <div class="guest-card">
                @yield('content')
            </div>

            <p class="guest-foot">
                <a href="{{ route('help.index') }}">Bantuan</a> ·
                <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> ·
                <a href="{{ route('legal.privacy') }}">Privasi</a>
            </p>
        </main>
    </div>

    <script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
