<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bantuan · {{ config('app.name', 'Money Record') }}</title>
    <meta name="description" content="Panduan lengkap semua fitur Money Record.">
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
            <span>{{ auth()->check() ? 'Kembali ke aplikasi' : 'Kembali ke beranda' }}</span>
        </a>
        <a href="{{ route('landing') }}" class="help-logo">
            <img src="{{ asset('logo/logo1.png') }}" alt="" width="30" height="30">
            <span>Money Record</span>
        </a>
        @include('partials.zf-nav-actions')
    </div>
</header>

<main class="help-wrap">
    <div class="help-hero">
        <h1 class="help-h1">Butuh bantuan?</h1>
        <p class="help-lead">
            Semua panduan Money Record dalam satu tempat. Pilih topik di bawah atau cari yang kamu butuhkan.
        </p>

        <label class="sr-only" for="help-search">Cari panduan</label>
        <div class="help-search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="help-search" placeholder="Cari panduan…" autocomplete="off">
        </div>
    </div>

    @foreach (collect($groups)->groupBy('group') as $group => $articles)
        <section class="help-group">
            <h2 class="help-group-title">{{ $group }}</h2>

            <div class="help-cards">
                @foreach ($articles as $article)
                    <a href="{{ route('help.show', $article['slug']) }}" class="help-card"
                       data-search="{{ mb_strtolower($article['title'].' '.$article['summary']) }}">
                        <span class="help-card-icon"><i class="{{ $article['icon'] }}" aria-hidden="true"></i></span>
                        <span class="help-card-body">
                            <strong>{{ $article['title'] }}</strong>
                            <span>{{ $article['summary'] }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-right help-card-arrow" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    <p class="help-empty hidden" id="help-empty">
        Tidak ada panduan yang cocok. Coba kata kunci lain.
    </p>
</main>

<footer class="help-footer">
    <a href="{{ route('changelog') }}">Changelog</a> ·
    <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> ·
    <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a> ·
    <a href="{{ route('legal.contact') }}">Kontak</a>
</footer>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('help-search');
    const cards = Array.from(document.querySelectorAll('.help-card'));
    const groups = Array.from(document.querySelectorAll('.help-group'));
    const empty = document.getElementById('help-empty');

    input?.addEventListener('input', function () {
        const q = input.value.trim().toLowerCase();
        let shown = 0;

        cards.forEach(function (card) {
            const hit = !q || card.dataset.search.includes(q);
            card.classList.toggle('hidden', !hit);
            if (hit) shown++;
        });

        groups.forEach(function (g) {
            g.classList.toggle('hidden', !g.querySelector('.help-card:not(.hidden)'));
        });

        empty.classList.toggle('hidden', shown > 0);
    });
});
</script>
<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
</body>
</html>

