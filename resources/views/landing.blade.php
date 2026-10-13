<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Money Record — Catat Keuangan Pribadi dengan Mudah &amp; Cerdas</title>
    @include('partials.theme-head')
    @include('partials.seo-head')
    <meta name="theme-color" content="#000000">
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
            <a href="#fitur" class="btn btn-ghost btn-sm">Fitur</a>
            <a href="#cara-kerja" class="btn btn-ghost btn-sm">Cara Kerja</a>
            <a href="{{ route('help.index') }}" class="btn btn-ghost btn-sm">Bantuan</a>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-theme-toggle aria-label="Ganti tema terang/gelap" title="Ganti tema">
                <i class="fa-solid fa-sun" data-theme-icon aria-hidden="true"></i>
            </button>
            <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar Gratis</a>
        </nav>

        <div class="lp-links lp-nav-links-mobile">
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-theme-toggle aria-label="Ganti tema terang/gelap">
                <i class="fa-solid fa-sun" data-theme-icon aria-hidden="true"></i>
            </button>
            <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
        </div>
    </div>
</header>

<main>
    {{-- ---------------------------------------------------- hero --}}
    <section class="lp-hero">
        <div class="lp-hero-inner">
            <p class="lp-badge">
                <i class="fa-solid fa-check-circle" aria-hidden="true"></i>
                Gratis selamanya &middot; tanpa kartu kredit
            </p>

            <h1 class="lp-h1">
               Kendalikan<br>
                <span>uangmu, akhirnya rapi.</span>
            </h1>

            <p class="lp-lead">
                Catat pemasukan, pengeluaran, aset, dan hutang piutang dalam hitungan detik.
                Pahami ke mana uangmu pergi — lengkap dengan asisten AI yang memakai
                API key kamu sendiri.
            </p>

            <div class="lp-cta">
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-rocket" aria-hidden="true"></i>
                    Mulai Gratis Sekarang
                </a>
                <a href="{{ route('help.index') }}" class="btn btn-secondary btn-lg">
                    Lihat Panduan
                </a>
            </div>

            <p class="lp-note">
                <i class="fa-solid fa-mobile-screen" aria-hidden="true"></i>
                Bisa dipasang di Android &amp; iPhone — jalan seperti aplikasi biasa.
            </p>
        </div>
    </section>

    {{-- ---------------------------------------------------- features --}}
    <section class="lp-section lp-section-alt" id="fitur">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">Fitur</p>
                <h2 class="lp-h2">Semua yang kamu butuhkan untuk controlling keuangan</h2>
                <p class="lp-sub">
                    Dari catatan sederhana sampai analisis mendalam — semua dalam satu aplikasi.
                </p>
            </div>

            <div class="lp-features">
                @foreach ([
                    ['fa-solid fa-receipt', 'Transaksi Rapi',
                     'Catat pemasukan, pengeluaran, dan transfer antar aset. Mode banyak baris buat catat 10 transaksi sekaligus.'],
                    ['fa-solid fa-wallet', 'Kelola Aset',
                     'Kelola tunai, rekening, investasi, dan lainnya. Saldo otomatis ikut berubah setiap ada transaksi.'],
                    ['fa-solid fa-handshake', 'Hutang &amp; Piutang',
                     'Catat uang yang dipinjam dan yang dipinjamkan, lengkap dengan cicilan, jatuh tempo, dan pengingat.'],
                    ['fa-solid fa-chart-pie', 'Analisis Mendalam',
                     'Lihat ke mana uang paling banyak keluar, bandingan bulan ke bulan, dan skor kesehatan keuangan.'],
                    ['fa-solid fa-sparkles', 'Asisten AI',
                     'Tanya apa saja tentang keuanganmu. Pakai API key milikmu sendiri — OpenAI, Claude, Gemini, Ollama, dan lainnya.'],
                    ['fa-solid fa-camera', 'Pindai Struk',
                     'Foto struk atau screenshot rekening, AI membacanya lalu kamu pilih mana yang mau disimpan.'],
                    ['fa-solid fa-paper-plane', 'Notifikasi Telegram',
                     'Dapat pengingat sebelum jatuh tempo hutang piutang, langsung di chat Telegram kamu.'],
                    ['fa-solid fa-file-export', 'Ekspor CSV &amp; PDF',
                     'Unduh riwayatmu kapan saja dalam format CSV untuk Excel atau PDF untuk dicetak.'],
                    ['fa-solid fa-mobile-screen', 'Aplikasi Mobile',
                     'Pasang di layar utama HP. Bisa dipakai offline untuk halaman yang sudah pernah dibuka.'],
                ] as [$icon, $title, $text])
                    <article class="lp-feature">
                        <span class="lp-feature-icon"><i class="{{ $icon }}" aria-hidden="true"></i></span>
                        <h3>{!! $title !!}</h3>
                        <p>{!! $text !!}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ---------------------------------------------------- how it works --}}
    <section class="lp-section" id="cara-kerja">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">Cara Kerja</p>
                <h2 class="lp-h2">Lima menit untuk mulai, selamanya untuk lengkap</h2>
            </div>

            <div class="lp-steps">
                @foreach ([
                    ['Buat akun gratis', 'Cukup nama, email, dan password. Tidak perlu kartu kredit.'],
                    ['Masukkan asetmu', 'Tambahkan dompet, rekening, dan investasi dengan saldo awal saat ini.'],
                    ['Catat transaksi', 'Pemasukan, pengeluaran, atau transfer — satu entri per baris.'],
                    ['Pantau dari grafik', 'Lihat pola pengeluaranmu lewat grafik dan analisis otomatis.'],
                    ['Tanya asisten AI', 'Dapat jawaban personalized tentang keuanganmu kapan saja.'],
                ] as [$title, $text])
                    <article class="lp-step">
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ---------------------------------------------------- shots --}}
    <section class="lp-section lp-section-alt">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">Tampilan</p>
                <h2 class="lp-h2">Bersih, jelas, dan enak dilihat</h2>
            </div>

            <div class="lp-shots">
                @foreach ([
                    ['dashboard-desktop.png', 'Dashboard — ringkasan dan budget'],
                    ['analisis-desktop.png', 'Analisis — pola pengeluaranmu'],
                    ['dashboard-mobile.png', 'Tampilan mobile — jalan seperti aplikasi'],
                ] as [$file, $caption])
                    <figure class="lp-shot">
                        <img src="{{ asset('screenshoot/'.$file) }}" alt="{{ $caption }}" loading="lazy" width="640" height="400">
                        <figcaption class="lp-shot-caption">{{ $caption }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ---------------------------------------------------- faq --}}
    <section class="lp-section">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">FAQ</p>
                <h2 class="lp-h2">Pertanyaan yang sering diajukan</h2>
            </div>

            <div class="lp-faq">
                @foreach ([
                    ['Apakah Money Record benar-benar gratis?',
                     'Ya. Semua fitur tersedia gratis tanpa batasan. Kami tidak pernah meminta pembayaran, dan tidak ada iklan di dalam aplikasi.'],
                    ['Apakah data saya aman?',
                     'Semua data disimpan di database terpisah per pengguna. Password di-hash dengan bcrypt sehingga tidak bisa dibaca siapa pun, termasuk admin kami. API key AI dan bot token disimpan terenkripsi.'],
                    ['Saya harus bayar untuk fitur AI?',
                     'Tidak. Kamu memakai API key milikmu sendiri dari provider yang kamu pilih, jadi biaya sepenuhnya di tanganmu. Kalau tidak punya key, kamu tetap bisa memakai semua fitur lain.'],
                    ['Bisa dipakai di HP?',
                     'Bisa. Aplikasi ini Progressive Web App — bisa dipasang ke layar utama Android dan iPhone, dan berjalan layar penuh seperti aplikasi biasa.'],
                    ['Apakah harus terhubung internet?',
                     'Untuk membuka halaman yang sudah pernah kamu lihat, tidak perlu. Untuk menyimpan transaksi baru, kamu perlu koneksi.'],
                    ['Bagaimana kalau lupa password?',
                     'Hubungi kami dan kami bantu reset. Pastikan kamu menggunakan email yang terdaftar.'],
                ] as [$q, $a])
                    <details class="lp-faq-item">
                        <summary>{{ $q }}</summary>
                        <div class="lp-faq-body">{{ $a }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ---------------------------------------------------- cta --}}
    <section class="lp-section pt-0">
        <div class="lp-section-inner">
            <div class="lp-cta-panel">
                <h2>Siap mulai mencatat dengan rapi?</h2>
                <p>Gratis, tanpa kartu kredit, dan bisa uninstall kapan saja. Data kamu tetap milikmu.</p>
                <a href="{{ route('register') }}" class="btn btn-lg bg-white-brand">
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    Buat Akun Gratis
                </a>
            </div>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-footer-links">
        <a href="{{ route('help.index') }}">Bantuan</a>
        <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a>
        <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
        <a href="{{ route('legal.contact') }}">Kontak</a>
    </div>
    <p>&copy; {{ now()->year }} Money Record — Aplikasi pencatat keuangan pribadi.</p>
</footer>

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
@include('partials.pwa')
</body>
</html>
