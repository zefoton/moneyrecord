<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Syarat &amp; Ketentuan · Money Record</title>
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
    <h1 class="help-h1">Syarat &amp; Ketentuan</h1>
    <p class="help-lead">Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</p>

    @foreach ([
        ['1. Tentang Layanan', [
            'Money Record adalah aplikasi gratis untuk pencatatan keuangan pribadi.',
            'Dengan mendaftar, kamu menyatakan berusia minimal 18 tahun atau punya izin wali jika masih di bawah umur.',
            'Akun yang dibuat adalah tanggung jawabmu sendiri. Jaga kerahasiaan passwordmu dan jangan dibagikan kepada siapa pun.',
        ]],
        ['2. Data yang Kamu Simpan', [
            'Data keuangan yang kamu masukkan adalah milikmu. Kami hanya menyimpannya untuk menyediakan layanan kepadamu.',
            'Kami tidak menjual, menyewakan, atau membagikan data ke pihak ketiga untuk tujuan komersial.',
            'Kamu bebas mengekspor datamu kapan saja lewat fitur CSV dan PDF, dan bisa menghapus akunmu kapan saja dengan menghubungi kami.',
        ]],
        ['3. Penggunaan yang Dilarang', [
            'Jangan gunakan aplikasi ini untuk aktivitas yang melanggar hukum.',
            'Jangan mencoba menembus keamanan, mengakses data pengguna lain, atau mengganggu layanan kami.',
            'Kami berhak menonaktifkan akun yang melanggar ketentuan ini.',
        ]],
        ['4. Fitur AI dan Provider Pihak Ketiga', [
            'Fitur asisten AI memakai API key milikmu sendiri dari provider pilihanmu.',
            'Money Record tidak menyediakan, memiliki, atau menjamin model AI apa pun.',
            'Biaya pemakaian AI sepenuhnya menjadi tanggung jawabmu kepada provider terkait.',
            'Data ringkasan keuanganmu dikirim ke provider yang kamu pilih. Pilih provider yang kamu percaya.',
        ]],
        /*
        ['5. Integrasi Telegram', [
            'Integrasi Telegram memakai bot token milikmu sendiri.',
            'Kami tidak bertanggung jawab atas pengiriman pesan yang gagal karena kesalahan konfigurasi atau layanan pihak ketiga.',
        ]],
        */
        ['5. Dukungan dan Ketersediaan', [
            'Kami berupaya menjaga layanan tetap tersedia, tetapi tidak menjamin layanan bebas gangguan.',
            'Fitur dapat berubah atau ditambahkan sewaktu-waktu.',
        ]],
        ['6. Perubahan Ketentuan', [
            'Ketentuan ini dapat diperbarui. Perubahan besar akan kami umumkan di dalam aplikasi.',
            'Dengan tetap memakai layanan setelah perubahan, kamu dianggap menyetujuinya.',
        ]],
        ['8. Kontak', [
            'Untuk pertanyaan mengenai ketentuan ini, hubungi kami melalui halaman kontak.',
        ]],
    ] as [$heading, $lines])
        <section class="help-section">
            <h2>{{ $heading }}</h2>
            <ul>
                @foreach ($lines as $line)<li>{{ $line }}</li>@endforeach
            </ul>
        </section>
    @endforeach
</main>

<script src="{{ App\Support\AssetUrl::of('js/app.js') }}" defer></script>
</body>
</html>

