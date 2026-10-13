{{-- Bagian 4 — SEO head, settings-driven (group `seo`).
     Emits title/description/keywords/robots + OG/Twitter + JSON-LD on the
     public and authenticated layouts. The panel layout stays noindex and does
     not include this. The per-page <title> keeps coming from @yield. --}}
@php
    $seo = \App\Support\Seo::config();
    $title = trim($seo['title']) !== '' ? $seo['title'] : \App\Support\Seo::DEFAULT_TITLE;
    $description = trim($seo['description']) !== '' ? $seo['description'] : \App\Support\Seo::DEFAULT_DESCRIPTION;
@endphp

@if ($seo['robots_allow'])
    <meta name="robots" content="index, follow">
@else
    <meta name="robots" content="noindex, nofollow">
@endif

@if (trim($seo['keywords']) !== '')
    <meta name="keywords" content="{{ $seo['keywords'] }}">
@endif

@if (trim($seo['favicon']) !== '')
    <link rel="icon" type="image/x-icon" href="{{ $seo['favicon'] }}">
    <link rel="apple-touch-icon" href="{{ $seo['favicon'] }}">
@endif

<meta property="og:site_name" content="{{ config('app.name', 'Money Record') }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ url()->current() }}">
@if (trim($seo['og_image']) !== '')
    <meta property="og:image" content="{{ $seo['og_image'] }}">
@endif

<meta name="twitter:card" content="{{ trim($seo['og_image']) !== '' ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">

@if (\App\Support\Seo::jsonLd())
    <script type="application/ld+json" nonce="{{ request()->attributes->get('csp_nonce') }}">
        {!! json_encode(\App\Support\Seo::jsonLd(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
    </script>
@endif