<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Admin') · {{ config('app.name', 'Money Record') }}</title>
    @include('partials.theme-head')
    <meta name="theme-color" content="#101113">

    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/app.css') }}">
    {{-- Loaded right after app.css: every layout opts into the dark theme by
         setting data-theme="light" on <html>, and this file remaps the tokens
         plus corrects the few components app.css hardcodes. Never "fix" a dark
         bug in app.css - add an override here instead. --}}
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/shadcn.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/layout.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/admin.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap">
</head>
<body>

<div class="admin-shell">
    <div class="sidebar-overlay" id="sidebar-overlay" hidden></div>
    <aside class="admin-side" id="app-sidebar">
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                <img src="{{ asset('logo/logo1.png') }}" alt="" width="34" height="34">
                <div>
                    <strong>Panel Admin</strong>
                    <span>{{ auth()->user()->roleEnum()->label() }}</span>
                </div>
            </a>
            <button type="button" class="sidebar-close" id="sidebar-close" aria-label="Tutup menu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        {{-- The nav is grouped by the seven admin modules from the brief. A
             module's links only appear once its routes exist, so the panel
             never shows a menu item that 404s; each later phase drops its
             links into the group that is already here. --}}
        <nav class="admin-nav">
            <p class="admin-nav-title">Platform</p>
            <a href="{{ route('admin.dashboard') }}"
               class="admin-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Ringkasan
            </a>

            <p class="admin-nav-title">Pengguna</p>
            <a href="{{ route('admin.users.index') }}"
               class="admin-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-users" aria-hidden="true"></i> Kelola Akun
            </a>
            <a href="{{ route('admin.logs.index') }}"
               class="admin-link {{ request()->routeIs('admin.logs.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Log Audit &amp; Keamanan
            </a>

            <p class="admin-nav-title">Konten</p>
            <a href="{{ route('admin.articles.index') }}"
               class="admin-link {{ request()->routeIs('admin.articles.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-book" aria-hidden="true"></i> Artikel Bantuan
            </a>
            <a href="{{ route('admin.changelog.index') }}"
                class="admin-link {{ request()->routeIs('admin.changelog.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Catatan Rilis Web
            </a>
            <a href="{{ route('admin.mobile-changelog.index') }}"
                class="admin-link {{ request()->routeIs('admin.mobile-changelog.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-mobile-screen" aria-hidden="true"></i> Catatan Rilis Mobile
            </a>
            <a href="{{ route('admin.donasi.index') }}"
                class="admin-link {{ request()->routeIs('admin.donasi.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i> Donasi & Dukungan
            </a>
<a href="{{ route('admin.seo.index') }}"
                class="admin-link {{ request()->routeIs('admin.seo.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-magnifying-glass-chart" aria-hidden="true"></i> SEO & Meta
            </a>
            <a href="{{ route('admin.analitik.index') }}"
                class="admin-link {{ request()->routeIs('admin.analitik.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Analitik & Statistik
            </a>

            <p class="admin-nav-title">Komunikasi</p>
            <a href="{{ route('admin.announcements.index') }}"
               class="admin-link {{ request()->routeIs('admin.announcements.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Pengumuman
            </a>
            <a href="{{ route('admin.email.index') }}"
               class="admin-link {{ request()->routeIs('admin.email.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-envelope" aria-hidden="true"></i> Server Email
            </a>
            <a href="{{ route('admin.feedback.index') }}"
               class="admin-link {{ request()->routeIs('admin.feedback.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-inbox" aria-hidden="true"></i> Kotak Masukan
                @if (\App\Models\FeedbackReport::query()->where('status', 'new')->exists())
                    <span class="admin-nav-dot" title="Ada masukan baru" aria-label="Ada masukan baru"></span>
                @endif
            </a>

            <p class="admin-nav-title">Sistem</p>
            <a href="{{ route('admin.opensource.index') }}"
               class="admin-link {{ request()->routeIs('admin.opensource.*') ? 'is-active' : '' }}">
                <i class="fa-brands fa-github" aria-hidden="true"></i> Open Source &amp; GitHub
            </a>
            <a href="{{ route('admin.mobile.index') }}"
               class="admin-link {{ request()->routeIs('admin.mobile.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i> Aplikasi Mobile
            </a>
            @auth
                @if (auth()->user()->hasRole(\App\Models\UserRole::SuperAdmin))
                <a href="{{ route('admin.sistem.index') }}"
                   class="admin-link {{ request()->routeIs('admin.sistem.index') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-sliders" aria-hidden="true"></i> Perkakas Sistem
                </a>
                <a href="{{ route('admin.sistem.bot-protection.index') }}"
                   class="admin-link {{ request()->routeIs('admin.sistem.bot-protection*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Bot Protection
                </a>
                <a href="{{ route('admin.sistem.logs') }}"
                   class="admin-link {{ request()->routeIs('admin.sistem.logs*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i> Log Aplikasi
                </a>
                <a href="{{ route('admin.sistem.queue') }}"
                   class="admin-link {{ request()->routeIs('admin.sistem.queue') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-list-check" aria-hidden="true"></i> Antrean Pekerjaan
                </a>
                @endif
            @endauth

            {{-- Donasi, Master Data, Broadcast, Sistem: links land here as each
                 module's phase ships. --}}
        </nav>

        <div class="admin-side-foot">
            <a href="{{ route('dashboard') }}" class="admin-back">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Aplikasi
            </a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" class="btn btn-ghost btn-icon admin-burger" id="sidebar-toggle"
                        aria-label="Buka menu" aria-expanded="false" aria-controls="app-sidebar">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <h1 class="admin-title truncate">@yield('page-title', 'Ringkasan')</h1>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                @include('partials.zf-nav-actions')
                <button type="button" class="btn btn-ghost btn-icon theme-toggle-btn" data-theme-toggle
                        aria-label="Ganti tema terang/gelap" title="Ganti tema terang/gelap">
                    <i class="fa-solid fa-sun" data-theme-icon aria-hidden="true"></i>
                </button>
                <span class="badge {{ auth()->user()->roleEnum()->badgeClass() }} admin-role-badge">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <span class="admin-role-label">{{ auth()->user()->roleEnum()->label() }}</span>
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

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>

