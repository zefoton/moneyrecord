<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Changelog &amp; Riwayat Pembaruan Mobile · Money Record</title>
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
    <div class="mb-4">
        <div class="flex items-center gap-2 mb-2">
            <span class="badge badge-brand"><i class="fa-solid fa-mobile-screen mr-1"></i> Aplikasi Mobile</span>
            <span class="badge badge-neutral">Android &amp; iOS</span>
        </div>
        <h1 class="help-h1">Catatan Rilis Aplikasi Mobile</h1>
        <p class="help-lead">Perjalanan pembaruan, peningkatan performa, dan fitur-fitur baru Money Record Mobile dari versi perdana v1.0.0 hingga versi terbaru saat ini.</p>
    </div>

    {{-- Switcher Tab Platform: Web vs Mobile --}}
    <div class="flex items-center gap-2 mb-4 p-1 bg-surface-muted rounded-xl border border-border" style="max-width: 360px;">
        <a href="{{ route('changelog') }}" class="flex-1 text-center py-2 px-3 rounded-lg text-xs font-medium text-muted hover:text-foreground transition-all">
            <i class="fa-solid fa-globe mr-1"></i> Changelog Web
        </a>
        <a href="{{ route('mobile.changelog') }}" class="flex-1 text-center py-2 px-3 rounded-lg text-xs font-semibold bg-surface text-brand shadow-sm border border-border transition-all">
            <i class="fa-solid fa-mobile-screen mr-1"></i> Changelog Mobile
        </a>
    </div>

    @forelse ($changelogs as $log)
        <article class="card card-pad mb-4">
            <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
                <h2 class="font-bold text-base m-0">{{ $log->version }} - {{ $log->title }}</h2>
                @if ($log->badge_label)
                    <span class="badge {{ $log->badge_class ?: 'badge-brand' }} font-semibold">{{ $log->badge_label }}</span>
                @endif
            </div>

            @if ($log->release_date)
                <div class="text-xs text-muted mb-2">
                    <i class="fa-regular fa-calendar mr-1"></i> {{ $log->release_date->translatedFormat('d F Y') }}
                </div>
            @endif

            @if ($log->summary)
                <p class="text-sm text-muted mb-3">{{ $log->summary }}</p>
            @endif

            @if (!empty($log->items))
                <ul class="text-sm space-y-2 m-0 p-0 pl-4">
                    @foreach ($log->items as $item)
                        <li class="mb-2">
                            {{ str_replace(['—', '–', '&mdash;'], '-', $item) }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>
    @empty
        <div class="card card-pad text-center">
            <p class="text-muted">Belum ada catatan rilis mobile yang dipublikasikan.</p>
        </div>
    @endforelse
</main>

<footer class="help-footer">
    <a href="{{ route('help.index') }}">Bantuan</a> ·
    <a href="{{ route('changelog') }}">Changelog Web</a> ·
    <a href="{{ route('mobile.changelog') }}">Changelog Mobile</a> ·
    <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> ·
    <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a> ·
    <a href="{{ route('legal.contact') }}">Kontak</a>
</footer>

</body>
</html>

