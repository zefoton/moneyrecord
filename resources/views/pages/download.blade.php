<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Unduh Aplikasi Android · Money Record</title>
    @include('partials.theme-head')
    @include('partials.seo-head')
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">

    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/app.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/shadcn.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/landing.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@500;600;700&family=Inter:wght@400;500;600&display=swap">
</head>
<body class="landing-body">

<header class="lp-nav">
    <div class="lp-nav-inner">
        <a href="{{ route('landing') }}" class="lp-logo">
            <img src="{{ asset('logo/logo1.png') }}" alt="" width="34" height="34">
            <span>Money Record</span>
        </a>

        <nav class="lp-links lp-nav-links-desktop" aria-label="Navigasi utama">
            <a href="{{ route('landing') }}" class="btn btn-ghost btn-sm">Beranda</a>
            <a href="{{ route('landing') }}#fitur" class="btn btn-ghost btn-sm">Fitur Web</a>
            <a href="#fitur-mobile" class="btn btn-ghost btn-sm">Fitur Mobile</a>
            <a href="#cara-pasang" class="btn btn-ghost btn-sm">Cara Pasang</a>
            <a href="{{ route('help.index') }}" class="btn btn-ghost btn-sm">Bantuan</a>
            @include('partials.zf-nav-actions')
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-theme-toggle aria-label="Ganti tema terang/gelap" title="Ganti tema">
                <i class="fa-solid fa-sun" data-theme-icon aria-hidden="true"></i>
            </button>
            <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar Gratis</a>
        </nav>

        <div class="lp-links lp-nav-links-mobile">
            @include('partials.zf-nav-actions')
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-theme-toggle aria-label="Ganti tema terang/gelap">
                <i class="fa-solid fa-sun" data-theme-icon aria-hidden="true"></i>
            </button>
            <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
        </div>
    </div>
</header>

<main>
    {{-- Hero Section --}}
    <section class="lp-hero">
        <div class="lp-hero-inner">
            <p class="lp-badge">
                <i class="fa-brands fa-android text-brand" aria-hidden="true"></i>
                Khusus Android &middot; Versi {{ $version }} &middot; Rilis Stabil
            </p>

            <h1 class="lp-h1">
                Kendalikan Uangmu<br>
                <span>Langsung di Genggaman.</span>
            </h1>

            <p class="lp-lead">
                Aplikasi pencatat keuangan pribadi resmi Money Record untuk ponsel Android. Tetap bisa mencatat saat offline tanpa kuota, sinkronisasi instan saat online, catat bersama, dan asisten AI pintar.
            </p>

            <div class="lp-cta">
                <a href="{{ route('download.apk') }}" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                    Unduh File APK ({{ $size }})
                </a>
                @if(!empty($enablePlaystore) && !empty($playstoreUrl))
                    <a href="{{ $playstoreUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-lg">
                        <i class="fa-brands fa-google-play text-brand" aria-hidden="true"></i>
                        Google Play Store
                    </a>
                @endif
                <a href="#cara-pasang" class="btn btn-ghost btn-lg">
                    <i class="fa-solid fa-circle-question" aria-hidden="true"></i>
                    Cara Memasang APK
                </a>
            </div>

            <p class="lp-note">
                <i class="fa-solid fa-shield-halved text-brand" aria-hidden="true"></i>
                Berkas: {{ $filename }} &middot; {{ $minAndroid }} &middot; 100% Bebas Iklan
            </p>
        </div>
    </section>

    {{-- Info Spesifikasi Rilis APK --}}
    <section class="lp-section lp-section-alt">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">Informasi Berkas</p>
                <h2 class="lp-h2">Spesifikasi Paket Aplikasi</h2>
                <p class="lp-sub">Detail teknis paket instalasi resmi Money Record untuk Android.</p>
            </div>

            <div class="lp-features">
                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-code-branch" aria-hidden="true"></i></span>
                    <h3>Versi Aplikasi</h3>
                    <p>Versi {{ $version }} rilis stabil dengan performa ringan dan konsumsi memori hemat.</p>
                </article>

                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i></span>
                    <h3>Kompatibilitas Sistem</h3>
                    <p>{{ $minAndroid }}. Berjalan lancar di berbagai ponsel pintar Android modern.</p>
                </article>

                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-hard-drive" aria-hidden="true"></i></span>
                    <h3>Ukuran &amp; Berkas</h3>
                    <p>Ukuran paket rilis {{ $size }} (Nama berkas: <code>{{ $filename }}</code>). Ringan dan cepat diunduh.</p>
                </article>

                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
                    <h3>Keamanan Terjamin</h3>
                    <p>Paket instalasi resmi langsung dari server Money Record tanpa perantara, bebas iklan, dan bebas pelacak pihak ketiga.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Fitur Unggulan Mobile --}}
    <section class="lp-section" id="fitur-mobile">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">Keunggulan Mobile</p>
                <h2 class="lp-h2">Fitur Unggulan di Ponsel Anda</h2>
                <p class="lp-sub">Pengalaman pencatatan terbaik yang dirancang khusus untuk kenyamanan genggaman satu tangan.</p>
            </div>

            <div class="lp-features">
                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-wifi" aria-hidden="true"></i></span>
                    <h3>Mode Offline &amp; Auto-Sync</h3>
                    <p>Sedang di tempat terpencil atau kuota habis? Anda tetap bisa mencatat pengeluaran. Begitu ponsel tersambung internet, data otomatis disinkronkan ke server.</p>
                </article>

                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                    <h3>Catat Banyak Sekaligus (Batch)</h3>
                    <p>Habis belanja banyak item atau belanja bulanan? Masukkan seluruh item dalam satu layar cepat tanpa harus mengisi form berkali-kali.</p>
                </article>

                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-robot" aria-hidden="true"></i></span>
                    <h3>Asisten Finansial AI</h3>
                    <p>Konsultasikan anggaran, evaluasi pengeluaran, dan dapatkan saran keuangan cerdas langsung melalui obrolan AI kapan saja.</p>
                </article>

                <article class="lp-feature">
                    <span class="lp-feature-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                    <h3>Catat Bersama &amp; Hutang Piutang</h3>
                    <p>Kelola catatan keuangan bersama pasangan atau rekan bisnis, dan pantau catatan hutang piutang dengan pelunasan instan.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Panduan Pemasangan APK --}}
    <section class="lp-section lp-section-alt" id="cara-pasang">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">Panduan Pemasangan</p>
                <h2 class="lp-h2">Cara Memasang File APK di Android</h2>
                <p class="lp-sub">Ikuti 4 langkah mudah berikut untuk memasang aplikasi di perangkat Android Anda.</p>
            </div>

            <div class="lp-steps">
                <article class="lp-step">
                    <h3>Unduh File APK</h3>
                    <p>Klik tombol <strong>"Unduh File APK"</strong> untuk mengunduh berkas installer resmi <code>{{ $filename }}</code> ke HP Anda.</p>
                </article>

                <article class="lp-step">
                    <h3>Buka Berkas Download</h3>
                    <p>Setelah pengunduhan selesai, buka panel notifikasi HP Anda atau buka aplikasi <em>File Manager &gt; Folder Download</em>.</p>
                </article>

                <article class="lp-step">
                    <h3>Izinkan Sumber Dikenal</h3>
                    <p>Jika muncul peringatan keamanan, buka <strong>Setelan (Settings)</strong> lalu aktifkan izin <strong>"Izinkan dari sumber ini"</strong>.</p>
                </article>

                <article class="lp-step">
                    <h3>Pasang &amp; Mulai Mencatat</h3>
                    <p>Tekan tombol <strong>Install (Pasang)</strong>. Setelah selesai, buka aplikasi Money Record dan login ke akun Anda.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Bottom CTA Panel --}}
    <section class="lp-section">
        <div class="lp-section-inner">
            <div class="lp-cta-panel">
                <h2>Mulai Kelola Keuanganmu Hari Ini</h2>
                <p>Unduh aplikasinya sekarang untuk kemudahan di genggaman, atau buka versi web kapan saja dari komputer Anda.</p>
                <div class="lp-cta">
                    <a href="{{ route('download.apk') }}" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                        Unduh File APK Sekarang
                    </a>
                    <a href="{{ route('landing') }}" class="btn btn-ghost btn-lg">
                        Buka Versi Website
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-footer-inner text-center">
        <div class="lp-footer-links">
            <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
            <span>&middot;</span>
            <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a>
            <span>&middot;</span>
            <a href="{{ route('help.index') }}">Pusat Bantuan</a>
            <span>&middot;</span>
            <a href="{{ route('landing') }}">Beranda</a>
        </div>
        <p class="text-xs text-muted">&copy; {{ date('Y') }} Money Record. Hak cipta dilindungi.</p>
    </div>
</footer>

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}"></script>
</body>
</html>

