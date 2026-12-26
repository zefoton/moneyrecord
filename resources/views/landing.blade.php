@php
    $githubUrl = (string) \App\Models\Setting::get('opensource.github_url', 'https://github.com/zefoton-technologies/moneyrecord');
    $showGithubNav = (bool) \App\Models\Setting::get('opensource.show_navbar', true);
    $repoLabel = (string) \App\Models\Setting::get('opensource.repo_label', 'GitHub');
    $osLicense = (string) \App\Models\Setting::get('opensource.license', 'MIT License');
    $osDescription = (string) \App\Models\Setting::get(
        'opensource.description',
        'Money Record adalah proyek open source oleh Zefoton Technologies yang dapat diaudit, dikembangkan, dan di-self-host secara bebas.'
    );
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Money Record - Open Source Personal Finance by Zefoton Technologies</title>
    @include('partials.theme-head')
    @include('partials.seo-head')
    <meta name="theme-color" content="#101113">
    <link rel="icon" type="image/png" href="{{ asset('logo/logo1.png') }}">

    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/app.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/shadcn.css') }}">
    <link rel="stylesheet" href="{{ App\Support\AssetUrl::of('css/landing.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap">
</head>
<body class="landing-body">

<div class="zf-scroll-progress" id="zf-scroll-progress" aria-hidden="true"></div>

<header class="lp-nav">
    <div class="lp-nav-inner">
        <a href="{{ route('landing') }}" class="lp-logo">
            <img src="{{ asset('logo/logo1.png') }}" alt="Money Record" width="34" height="34">
            <span>Money Record</span>
        </a>

        <nav class="lp-links lp-nav-links-desktop" aria-label="Navigasi utama">
            <a href="#fitur" class="btn btn-ghost btn-sm">Fitur</a>
            <a href="#opensource" class="btn btn-ghost btn-sm">Open Source</a>
            <a href="#cara-kerja" class="btn btn-ghost btn-sm">Cara Kerja</a>
            <a href="{{ route('help.index') }}" class="btn btn-ghost btn-sm">Bantuan</a>
            <a href="{{ route('download') }}" class="btn btn-ghost btn-sm">
                <i class="fa-brands fa-android" aria-hidden="true"></i> Android
            </a>
            <a href="https://zefoton.com/donate-id" target="_blank" rel="noopener noreferrer" class="zf-donate-btn">
                <i class="fa-solid fa-heart" aria-hidden="true"></i>
                <span>Donasi</span>
            </a>
            @if ($showGithubNav && $githubUrl !== '')
                <a href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer" class="zf-github-btn" aria-label="Repositori GitHub">
                    <i class="fa-brands fa-github" aria-hidden="true"></i>
                    <span>{{ $repoLabel }}</span>
                </a>
            @endif
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-theme-toggle aria-label="Ganti tema terang/gelap" title="Ganti tema">
                <i class="fa-solid fa-sun" data-theme-icon aria-hidden="true"></i>
            </button>
            <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar Gratis</a>
        </nav>

        <div class="lp-links lp-nav-links-mobile">
            <a href="https://zefoton.com/donate-id" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-icon btn-sm" aria-label="Donasi" title="Donasi">
                <i class="fa-solid fa-heart" aria-hidden="true"></i>
            </a>
            @if ($showGithubNav && $githubUrl !== '')
                <a href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-icon btn-sm" aria-label="GitHub" title="GitHub">
                    <i class="fa-brands fa-github" aria-hidden="true"></i>
                </a>
            @endif
            <a href="{{ route('download') }}" class="btn btn-ghost btn-icon btn-sm" title="Download Aplikasi" aria-label="Download Aplikasi">
                <i class="fa-brands fa-android" aria-hidden="true"></i>
            </a>
            <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
        </div>
    </div>
</header>

<main>
    {{-- ---------------------------------------------------- hero --}}
    <section class="lp-hero zf-hero-glow">
        <div class="lp-hero-inner">
            <p class="lp-badge">
                <i class="fa-brands fa-github" aria-hidden="true"></i>
                Open Source &middot; {{ $osLicense }} &middot; Zefoton Technologies
            </p>

            <h1 class="lp-h1">
                Kendalikan<br>
                <span>uangmu, akhirnya rapi.</span>
            </h1>

            <p class="lp-lead">
                Platform pencatat keuangan pribadi &amp; kolaboratif yang <strong>open source</strong> dan siap <strong>self-host</strong>. Satu aplikasi untuk semua catatan keuanganmu, lengkap dengan aplikasi Android dan REST API.
            </p>

            <div class="lp-cta">
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-rocket" aria-hidden="true"></i>
                    Mulai Gratis Sekarang
                </a>
                <a href="{{ route('download') }}" class="btn btn-secondary btn-lg">
                    <i class="fa-brands fa-android" aria-hidden="true"></i>
                    Download Aplikasi Android
                </a>
                @if ($githubUrl !== '')
                    <a href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-lg">
                        <i class="fa-brands fa-github" aria-hidden="true"></i>
                        Lihat di {{ $repoLabel }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ---------------------------------------------------- open source cobalt section --}}
    <section class="lp-section zf-cobalt-section" id="opensource">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow zf-cobalt-eyebrow">Open Source &amp; Self-Hosted</p>
                <h2 class="lp-h2 zf-cobalt-title">Transparan, bebas audit, dan milikmu sepenuhnya</h2>
                <p class="lp-sub zf-cobalt-sub">
                    {{ $osDescription }}
                </p>
            </div>

            <div class="zf-opensource-strip">
                <article class="zf-opensource-card">
                    <h3><i class="fa-solid fa-code-branch mr-2" aria-hidden="true"></i> Kode Terbuka</h3>
                    <p>Dirilis di bawah {{ $osLicense }}. Siapa pun dapat memeriksa keamanan kode, melaporkan bug, atau berkontribusi fitur baru di GitHub.</p>
                </article>
                <article class="zf-opensource-card">
                    <h3><i class="fa-solid fa-server mr-2" aria-hidden="true"></i> Self-Host Siap Pakai</h3>
                    <p>Jalankan instance pribadimu sendiri dengan Docker, PostgreSQL 16, dan Redis dalam hitungan menit. Data tetap berada di server milikmu.</p>
                </article>
                <article class="zf-opensource-card">
                    <h3><i class="fa-solid fa-mobile-screen-button mr-2" aria-hidden="true"></i> API Mobile Self-Host</h3>
                    <p>Arahkan aplikasi Android Money Record ke URL server self-host milikmu melalui endpoint discovery <code>/api/mobile</code>.</p>
                </article>
            </div>

            @if ($githubUrl !== '')
                <div class="lp-cta">
                    <a href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-lg bg-white-brand">
                        <i class="fa-brands fa-github" aria-hidden="true"></i>
                        Buka Repositori GitHub
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- ---------------------------------------------------- features --}}
    <section class="lp-section lp-section-alt" id="fitur">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">Fitur</p>
                <h2 class="lp-h2">Semua yang kamu butuhkan untuk mengelola keuangan</h2>
                <p class="lp-sub">
                    Dari catatan harian sederhana sampai analisis mendalam dan kolaborasi - semua dalam satu ekosistem.
                </p>
            </div>

            <div class="lp-features">
                @foreach ([
                    ['fa-solid fa-receipt', 'Transaksi Rapi',
                     'Catat pemasukan, pengeluaran, dan transfer antar aset. Mode banyak baris untuk mencatat banyak transaksi sekaligus.'],
                    ['fa-solid fa-wallet', 'Kelola Aset',
                     'Kelola tunai, rekening, investasi, dan lainnya. Saldo otomatis terhitung ulang secara atomik di setiap transaksi.'],
                    ['fa-solid fa-handshake', 'Hutang &amp; Piutang',
                     'Catat uang yang dipinjam dan yang dipinjamkan, lengkap dengan cicilan, jatuh tempo, dan pengingat otomatis.'],
                    ['fa-solid fa-chart-pie', 'Analisis Mendalam',
                     'Lihat pos pengeluaran terbesar, perbandingan bulan ke bulan, dan skor kesehatan keuanganmu secara real-time.'],
                    ['fa-solid fa-wand-magic-sparkles', 'Asisten AI',
                     'Tanya apa saja tentang keuanganmu dengan API key milikmu sendiri - OpenAI, Claude, Gemini, Ollama, dan lainnya.'],
                    ['fa-solid fa-camera', 'Pindai Struk',
                     'Foto struk atau tangkapan layar rekening, AI membacanya lalu kamu pilih item mana yang mau disimpan.'],
                    ['fa-solid fa-users', 'Catat Bersama',
                     'Kelola keuangan bersama pasangan, keluarga, atau rekan bisnis dalam satu ruang pencatatan real-time.'],
                    ['fa-solid fa-file-export', 'Ekspor CSV &amp; PDF',
                     'Unduh riwayat transaksimu kapan saja dalam format CSV untuk spreadsheet atau PDF siap cetak.'],
                ] as [$icon, $title, $text])
                    <article class="lp-feature zf-bento-card">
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
                <h2 class="lp-h2">Lima menit untuk mulai, siap dipakai setiap hari</h2>
            </div>

            <div class="lp-steps">
                @foreach ([
                    ['Buat akun gratis', 'Cukup nama, email, dan password. Atau jalankan server self-host milikmu sendiri.'],
                    ['Masukkan asetmu', 'Tambahkan dompet, rekening, dan investasi dengan saldo awal saat ini.'],
                    ['Catat transaksi', 'Pemasukan, pengeluaran, atau transfer - satu entri per baris atau mode batch.'],
                    ['Pantau dari grafik', 'Lihat pola pengeluaranmu lewat grafik dan analisis otomatis.'],
                    ['Hubungkan mobile & AI', 'Gunakan aplikasi Android atau tanya asisten AI dengan API key milikmu.'],
                ] as [$title, $text])
                    <article class="lp-step">
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ---------------------------------------------------- faq --}}
    <section class="lp-section lp-section-alt">
        <div class="lp-section-inner">
            <div class="lp-section-head">
                <p class="lp-eyebrow">FAQ</p>
                <h2 class="lp-h2">Pertanyaan yang sering diajukan</h2>
            </div>

            <div class="lp-faq">
                @foreach ([
                    ['Apakah Money Record benar-benar open source dan gratis?',
                     'Ya. Money Record dikembangkan secara open source oleh Zefoton Technologies. Kamu bisa menggunakannya gratis atau men-deploy sendiri di server pribadimu.'],
                    ['Apakah aplikasi mobile bisa diarahkan ke server self-host?',
                     'Ya. Aplikasi Android Money Record mendukung mode self-host dengan mengarahkan URL server ke alamat instance milikmu.'],
                    ['Apakah data saya aman?',
                     'Semua data terisolasi per pengguna. Password di-hash dengan bcrypt, dan API key AI maupun bot token disimpan terenkripsi.'],
                    ['Saya harus bayar untuk fitur AI?',
                     'Tidak. Kamu memakai API key milikmu sendiri dari provider pilihanmu, jadi biaya sepenuhnya di tanganmu.'],
                    ['Bagaimana kalau lupa password?',
                     'Gunakan fitur Lupa Password di halaman masuk. Sistem akan mengirimkan kode OTP verifikasi ke email terdaftar kamu.'],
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
            <div class="lp-cta-panel zf-security-banner">
                <h2>Siap mulai mencatat dengan rapi?</h2>
                <p>Gratis, open source, dan siap self-host. Dibangun dengan standar keamanan dan desain Zefoton Technologies.</p>
                <div class="lp-cta">
                    <a href="{{ route('register') }}" class="btn btn-lg bg-white-brand">
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        Buat Akun Gratis
                    </a>
                    <a href="https://zefoton.com/donate-id" target="_blank" rel="noopener noreferrer" class="btn btn-lg zf-donate-btn">
                        <i class="fa-solid fa-heart" aria-hidden="true"></i>
                        Dukung &amp; Donasi
                    </a>
                    @if ($githubUrl !== '')
                        <a href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-lg zf-btn-glass">
                            <i class="fa-brands fa-github" aria-hidden="true"></i>
                            Star di GitHub
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-footer-links">
        <a href="{{ route('help.index') }}">Bantuan</a>
        <a href="{{ route('changelog') }}">Changelog</a>
        <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a>
        <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
        <a href="{{ route('legal.contact') }}">Kontak</a>
        <a href="https://zefoton.com/donate-id" target="_blank" rel="noopener noreferrer">Donasi</a>
        @if ($githubUrl !== '')
            <a href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer">GitHub</a>
        @endif
    </div>
    <p>&copy; {{ now()->year }} Money Record by Zefoton Technologies - Open Source Personal Finance.</p>
</footer>

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    (function () {
        const bar = document.getElementById('zf-scroll-progress');
        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (bar && !prefersReduced) {
            const update = () => {
                const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
                const p = Math.min(1, Math.max(0, window.scrollY / max));
                bar.style.transform = 'scaleX(' + p + ')';
            };
            window.addEventListener('scroll', update, { passive: true });
            update();
        }
        if (!prefersReduced) {
            document.querySelectorAll('.zf-bento-card').forEach((card) => {
                card.addEventListener('pointermove', (e) => {
                    const r = card.getBoundingClientRect();
                    card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                    card.style.setProperty('--my', (e.clientY - r.top) + 'px');
                });
            });
        }
    })();
</script>
</body>
</html>
