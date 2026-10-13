<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') · {{ config('app.name', 'Money Record') }}</title>

    @include('partials.theme-head')
    @include('partials.seo-head')

    <meta name="theme-color" content="#000000">
    <meta name="color-scheme" content="dark">

    {{-- PWA / installability --}}
    <link rel="manifest" href="{{ route('manifest') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Money Record">
    <link rel="apple-touch-icon" href="{{ asset('logo/logo-192.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">

    {{-- Design system --}}
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/app.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/shadcn.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/layout.css') }}">
    @if($chatCss ?? true)
        <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/chat.css') }}">
    @endif

    {{-- Icons + typography --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&family=Inter:wght@400;500;600&display=swap">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    @stack('head')
</head>
<body>
    <a href="#main-content" class="skip-link">Lompat ke konten utama</a>

    {{-- Impersonation notice: shown only while a superadmin is inspecting an
         account. The orange bar is the permanent escape hatch back to /admin. --}}
    @include('partials.impersonate-banner')

    <div class="app-shell">
        {{-- Sidebar: fixed on desktop, slide-over on mobile --}}
        @include('partials.sidebar')

        <div class="app-main" id="app-main">
            @include('partials.header')

            <main class="app-body" id="main-content">
                @include('partials.flash')

                @yield('content')
            </main>

            @include('partials.footer')
        </div>
    </div>

    {{-- AI assistant: left drawer on desktop, bottom-right FAB on mobile --}}
    @include('partials.ai-chat')

    {{-- Receipt scan review sheet (only when the AI is usable) --}}
    @if (($aiState['ready'] ?? false))
        @include('partials.ai-scan-result', ['scanAssets' => auth()->user()->assets])
    @endif

    {{-- Toast host --}}
    <div class="toast-stack" id="toast-stack" aria-live="polite" aria-atomic="true"></div>

    {{-- Confirm dialog host --}}
    <div id="modal-host"></div>

    <script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
    <script src="{{ App\Support\AssetUrl::of('js/ai-chat.js') }}" defer></script>
    @include('partials.pwa')
    @stack('scripts')
</body>
</html>
