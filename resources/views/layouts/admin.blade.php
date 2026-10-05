<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Admin') · {{ config('app.name', 'Money Record') }}</title>
    <meta name="theme-color" content="#2563eb">

    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&family=Inter:wght@400;500;600&display=swap">
</head>
<body>

<div class="admin-shell">
    <aside class="admin-side">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <img src="{{ asset('logo/logo1.png') }}" alt="" width="34" height="34">
            <div>
                <strong>Panel Admin</strong>
                <span>{{ auth()->user()->roleEnum()->label() }}</span>
            </div>
        </a>

        <nav class="admin-nav">
            <p class="admin-nav-title">Platform</p>
            <a href="{{ route('admin.dashboard') }}"
               class="admin-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Ringkasan
            </a>

            <p class="admin-nav-title">Konten</p>
            <a href="{{ route('admin.articles.index') }}"
               class="admin-link {{ request()->routeIs('admin.articles.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-book" aria-hidden="true"></i> Artikel Bantuan
            </a>

            <p class="admin-nav-title">Pengguna</p>
            <a href="{{ route('admin.users.index') }}"
               class="admin-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-users" aria-hidden="true"></i> Kelola Akun
            </a>
        </nav>

        <div class="admin-side-foot">
            <a href="{{ route('dashboard') }}" class="admin-back">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Aplikasi
            </a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <h1 class="admin-title">@yield('page-title', 'Ringkasan')</h1>
            <div class="flex items-center gap-2">
                <span class="badge {{ auth()->user()->roleEnum()->badgeClass() }}">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    {{ auth()->user()->roleEnum()->label() }}
                </span>
                <span class="admin-avatar">{{ \Illuminate\Support\Str::of(auth()->user()->nama_lengkap)->substr(0,1)->upper() }}</span>
            </div>
        </header>

        <div class="admin-body">
            @include('partials.flash')

            @yield('content')
        </div>
    </main>
</div>

<div class="toast-stack" id="toast-stack" aria-live="polite"></div>
<div id="modal-host"></div>

<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
