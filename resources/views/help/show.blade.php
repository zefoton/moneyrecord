<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $article['title'] }} · Bantuan Money Record</title>
    <meta name="description" content="{{ $article['summary'] }}">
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
        <a href="{{ route('help.index') }}" class="help-brand">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Semua panduan</span>
        </a>
        <a href="{{ route('landing') }}" class="help-logo">
            <img src="{{ asset('logo/logo1.png') }}" alt="" width="30" height="30">
            <span>Money Record</span>
        </a>
        @include('partials.zf-nav-actions')
    </div>
</header>

<main class="help-wrap help-wrap-narrow">
    <nav class="help-crumb" aria-label="Breadcrumb">
        <a href="{{ route('help.index') }}">Bantuan</a>
        <span aria-hidden="true">/</span>
        <span>{{ $article['group'] }}</span>
    </nav>

    <article class="help-article">
        <header class="help-article-head">
            <span class="help-article-icon"><i class="{{ $article['icon'] }}" aria-hidden="true"></i></span>
            <h1 class="help-h1">{{ $article['title'] }}</h1>
            <p class="help-lead">{{ $article['summary'] }}</p>
        </header>

        @foreach ($article['sections'] as $section)
            <section class="help-section">
                <h2>{{ $section['heading'] }}</h2>
                <ul>
                    @foreach ($section['body'] as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </article>

    @if (! empty($related))
        <aside class="help-related">
            <h2>Baca juga</h2>
            <div class="help-cards">
                @foreach ($related as $item)
                    <a href="{{ route('help.show', $item['slug']) }}" class="help-card">
                        <span class="help-card-body">
                            <strong>{{ $item['title'] }}</strong>
                            <span>{{ $item['summary'] }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-right help-card-arrow" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </aside>
    @endif

    <div class="help-actions">
        <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="btn btn-primary">
            {{ auth()->check() ? 'Kembali ke Dashboard' : 'Buat akun gratis' }}
        </a>
        <a href="{{ route('legal.contact') }}" class="btn btn-secondary">Masih bingung? Hubungi kami</a>
    </div>
</main>

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
</body>
</html>

