<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Setup Akun') — Money Record</title>
    <meta name="robots" content="noindex">
    @include('partials.theme-head')
    <meta name="theme-color" content="#ffffff">
    <meta name="color-scheme" content="light">

    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">

    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/app.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/shadcn.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/guest.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/setup.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&family=Inter:wght@400;500;600&display=swap">
</head>
<body class="setup-body">
    <main class="setup-main">
        <div class="setup-card">
            <header class="setup-head">
                <img src="{{ asset('logo/logo1.png') }}" alt="" class="setup-logo" width="40" height="40">
                <div>
                    <p class="setup-eyebrow">Money Record</p>
                    <h1 class="setup-title">@yield('heading', 'Setup Akun')</h1>
                </div>
            </header>

            @include('setup._progress')

            @if (session('success'))
                <p class="alert alert-success" role="status">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="alert alert-error" role="alert">{{ session('error') }}</p>
            @endif
            @if ($errors->any())
                <p class="alert alert-error" role="alert">Periksa lagi isian yang ditandai.</p>
            @endif

            @yield('content')
        </div>

        <p class="setup-foot">
            <button type="submit" class="btn btn-ghost btn-sm" form="logout-form">
                Keluar dari akun
            </button>
        </p>
        <form method="POST" action="{{ route('logout') }}" id="logout-form" hidden>@csrf</form>
    </main>

    <script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
