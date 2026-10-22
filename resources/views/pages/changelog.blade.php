<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Changelog &amp; Riwayat Pembaruan · Money Record</title>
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
    </div>
</header>

<main class="help-wrap help-wrap-narrow">
    <div class="mb-4">
        <span class="badge badge-brand mb-2">Riwayat Versi</span>
        <h1 class="help-h1">Changelog &amp; Catatan Rilis</h1>
        <p class="help-lead">Perjalanan evolusi Money Record dari generasi awal hingga era pencatatan modern berbasis AI.</p>
    </div>

    {{-- v3.0.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-lg m-0">v3.0.0 &mdash; Era Baru Money Record: Lebih Cerdas, Kolaboratif &amp; Modern</h2>
            <span class="badge badge-brand font-semibold">Rilis Mayor (Major Update)</span>
        </div>
        <p class="text-sm text-muted mb-4">
            Versi 3.0.0 adalah pembaruan terbesar sepanjang sejarah Money Record. Kami merombak total antarmuka aplikasi, meningkatkan arsitektur sistem ke teknologi generasi terbaru di domain moneyrecord.app, serta menghadirkan asisten pintar berbasis AI untuk mengotomatisasi pencatatan Anda.
        </p>

        <ul class="text-sm space-y-2 m-0 p-0 pl-4">
            <li class="mb-2">
                <strong>🟢 Baru &mdash; AI Assistant &amp; Scan Struk Otomatis:</strong> Malas mengetik transaksi satu per satu? Gunakan fitur AI Assistant untuk berkonsultasi soal keuangan Anda, atau cukup foto dan unggah struk belanja Anda&mdash;AI kami akan membaca dan mencatatnya secara otomatis.
            </li>
            <li class="mb-2">
                <strong>🟢 Baru &mdash; Catat Bersama (Kolaborasi):</strong> Kelola keuangan bersama pasangan, keluarga, atau rekan bisnis dalam satu ruang pencatatan yang tersinkronisasi secara real-time.
            </li>
            <li class="mb-2">
                <strong>🟢 Baru &mdash; Manajemen Hutang &amp; Piutang:</strong> Catat dan pantau siapa yang meminjam uang Anda atau tagihan yang harus Anda bayar agar tidak ada lagi catatan yang terlupakan.
            </li>
            <li class="mb-2">
                <strong>🟢 Baru &mdash; Keamanan Akun Ekstra (OTP &amp; Pemulihan Kata Sandi):</strong> Penambahan sistem verifikasi kode OTP (One-Time Password) dan fitur Lupa Password mandiri yang lebih aman.
            </li>
            <li class="mb-2">
                <strong>🟢 Baru &mdash; Kirim Masukan &amp; Laporan Langsung:</strong> Menemukan kendala atau punya ide fitur? Kini Anda bisa mengirim laporan bug atau saran langsung ke tim Admin melalui formulir di dalam web.
            </li>
            <li class="mb-2">
                <strong>🔵 Peningkatan &mdash; Redesign Penuh &amp; Teknologi Generasi Baru:</strong> Tampilan antarmuka (UI/UX) yang sepenuhnya baru, lebih bersih, responsif di perangkat seluler, serta ditenagai infrastruktur modern yang jauh lebih cepat dan memiliki standar keamanan tingkat tinggi.
            </li>
        </ul>
    </article>

    {{-- v2.4.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">v2.4.0 &mdash; Penyesuaian Saldo &amp; Aset</h2>
            <span class="badge badge-neutral">Fitur Baru</span>
        </div>
        <ul class="text-sm m-0 p-0 pl-4">
            <li>
                <strong>🟢 Baru &mdash; Edit Nilai Saldo (Rekonsiliasi Aset):</strong> Kini Anda dapat mengubah dan menyesuaikan nilai saldo akhir secara langsung agar selaras dengan jumlah aset riil Anda di rekening maupun dompet tunai, tanpa merusak riwayat transaksi sebelumnya.
            </li>
        </ul>
    </article>

    {{-- v2.3.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">v2.3.0 &mdash; Pemeliharaan &amp; Stabilisasi Sistem</h2>
            <span class="badge badge-neutral">Maintenance</span>
        </div>
        <ul class="text-sm m-0 p-0 pl-4">
            <li>
                <strong>🟠 Perbaikan &mdash; Stabilisasi Performa:</strong> Perbaikan berbagai bug minor dan optimalisasi proses muat data (loading) pada halaman laporan bulanan agar tetap ringan digunakan.
            </li>
        </ul>
    </article>

    {{-- v2.2.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">v2.2.0 &mdash; Kontrol Anggaran &amp; Target Keuangan</h2>
            <span class="badge badge-neutral">Fitur Baru</span>
        </div>
        <ul class="text-sm space-y-2 m-0 p-0 pl-4">
            <li class="mb-2">
                <strong>🟢 Baru &mdash; Batas Pengeluaran (Budgeting):</strong> Tetapkan batas maksimal pengeluaran bulanan untuk mencegah pemborosan dan menjaga arus kas tetap sehat.
            </li>
            <li>
                <strong>🟢 Baru &mdash; Target Pemasukan:</strong> Buat target capaian pemasukan atau tabungan dan pantau persentase progresnya langsung dari dashboard.
            </li>
        </ul>
    </article>

    {{-- v2.1.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">v2.1.0 &mdash; Pembaruan Keamanan</h2>
            <span class="badge badge-neutral">Security</span>
        </div>
        <ul class="text-sm m-0 p-0 pl-4">
            <li>
                <strong>🔵 Peningkatan &mdash; Lapisan Keamanan Data:</strong> Peningkatan sistem proteksi akses pengguna dan enkripsi komunikasi data untuk memastikan privasi catatan keuangan Anda tetap terlindungi.
            </li>
        </ul>
    </article>

    {{-- v2.0.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">⚡ v2.0.0 &mdash; Modernisasi Sistem &amp; Fondasi Baru</h2>
            <span class="badge badge-brand font-semibold">Rilis Mayor (Major Update)</span>
        </div>
        <ul class="text-sm space-y-2 m-0 p-0 pl-4">
            <li class="mb-2">
                <strong>🔵 Peningkatan &mdash; Migrasi ke Teknologi Modern:</strong> Perombakan fondasi sistem dari kode generasi pertama ke framework web modern. Pembaruan ini membuat aplikasi jauh lebih cepat, terstruktur, dan siap menampung fitur-fitur analitik yang lebih kompleks.
            </li>
            <li>
                <strong>🔵 Peningkatan &mdash; Penyegaran Tampilan:</strong> Tata letak menu dan tabel transaksi yang lebih rapi untuk memudahkan navigasi harian.
            </li>
        </ul>
    </article>

    {{-- v1.4.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">v1.4.0 &mdash; Stabilisasi Aplikasi</h2>
            <span class="badge badge-neutral">Maintenance</span>
        </div>
        <ul class="text-sm m-0 p-0 pl-4">
            <li>
                <strong>🟠 Perbaikan &mdash; Peningkatan Kestabilan:</strong> Penyempurnaan akurasi kalkulasi saldo otomatis dan perbaikan kendala teknis pada sesi masuk (login) pengguna.
            </li>
        </ul>
    </article>

    {{-- v1.3.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">v1.3.0 &mdash; Penguatan Keamanan Dasar</h2>
            <span class="badge badge-neutral">Security</span>
        </div>
        <ul class="text-sm m-0 p-0 pl-4">
            <li>
                <strong>🔵 Peningkatan &mdash; Keamanan Sistem:</strong> Penambahan filter validasi input dan perlindungan ekstra terhadap potensi celah keamanan pada formulir pencatatan.
            </li>
        </ul>
    </article>

    {{-- v1.1.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">v1.1.0 &mdash; Pencatatan Sekaligus (Bulk Input)</h2>
            <span class="badge badge-neutral">Fitur Baru</span>
        </div>
        <ul class="text-sm m-0 p-0 pl-4">
            <li>
                <strong>🟢 Baru &mdash; Fitur Catat Banyak Sekaligus:</strong> Hemat waktu dengan memasukkan beberapa transaksi pemasukan atau pengeluaran sekaligus dalam satu kali simpan, tanpa perlu memuat ulang halaman berulang kali.
            </li>
        </ul>
    </article>

    {{-- v1.0.0 --}}
    <article class="card card-pad mb-4">
        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
            <h2 class="font-bold text-base m-0">🌱 v1.0.0 &mdash; Peluncuran Perdana (Initial Release)</h2>
            <span class="badge badge-neutral">Peluncuran Awal</span>
        </div>
        <ul class="text-sm m-0 p-0 pl-4">
            <li>
                <strong>🟢 Rilis Awal Money Record:</strong> Peluncuran versi pertama Money Record yang dibangun menggunakan PHP Native. Hadir dengan misi sederhana: menyediakan platform pencatatan pemasukan dan pengeluaran harian yang ringan, gratis, dan mudah diakses dari mana saja.
            </li>
        </ul>
    </article>
</main>

<footer class="help-footer">
    <a href="{{ route('help.index') }}">Bantuan</a> ·
    <a href="{{ route('changelog') }}">Changelog</a> ·
    <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> ·
    <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a> ·
    <a href="{{ route('legal.contact') }}">Kontak</a>
</footer>

</body>
</html>
