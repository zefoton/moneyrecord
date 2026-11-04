# Catatan Rilis & Riwayat Versi Money Record Web

Dokumen ini mencatat seluruh riwayat pembaruan, evolusi fitur, perbaikan, dan peningkatan performa aplikasi web **Money Record** dari versi rilis perdana hingga versi terkini.

---

## [v3.0.0+] - 2026-11-04 (Rilis Terbaru)
### Sorotan Utama:
Penyempurnaan alur transfer dan kolaborasi Catat Bersama (Shared Book), penguatan sistem proteksi bot Cloudflare Turnstile, serta peluncuran modul Catatan Rilis Mobile terintegrasi.

### Rincian Pembaruan:
- 🟢 **Baru - Halaman Publik & Admin Changelog Mobile**: Halaman publik `/mobile/changelog` yang menampilkan riwayat versi mobile (v1.0.0 s.d v1.5.6) lengkap dengan switcher platform dan kontrol CRUD mandiri di panel admin (`/admin/mobile-changelog`).
- 🟢 **Baru - Integrasi Cloudflare Turnstile Bot Protection**: Proteksi pendaftaran dan masuk akun dengan mode *Develop* dan *Production*, fallback graceful test key resmi, serta rotasi kunci zero-downtime (*Previous Secret Key*).
- 🟢 **Baru - Alur Terima & Potong Aset Catat Bersama**: Saat anggota menerima permintaan saldo bersama, anggota dapat memilih aset pribadi miliknya yang akan dipotong sebelum saldo kas bersama bertambah.
- 🟢 **Baru - Isolasi Anggota Buku Kas Bersama**: Dropdown permintaan dana hanya memuat akun pengguna yang terdaftar sebagai anggota di buku kas tersebut (`$otherMembers`), mencegah salah kirim dana ke pengguna luar.
- 🔵 **Peningkatan - Kepatuhan Penuh Content Security Policy (CSP)**: Penghapusan seluruh inline script dan pengikatan atribut `nonce` kriptografis pada setiap komponen Blade view.
- 🔵 **Peningkatan - Endpoint Discovery Mobile**: Endpoint `/api/mobile` dan `/api/mobile/v1/status` otomatis menyediakan data rilis APK terbaru (`latest_app_version`, `apk_size`, `apk_download_url`) untuk mendukung fitur In-App Auto Update di aplikasi ponsel.

---

## [v3.0.0] - 2026-10-22 (Rilis Mayor)
### Sorotan Utama:
Perombakan total antarmuka aplikasi, migrasi arsitektur sistem ke generasi terbaru di domain `moneyrecord.app`, serta asisten pintar berbasis AI.

### Rincian Pembaruan:
- 🟢 **Baru - Asisten Pintar AI & Scan Struk Otomatis**: Tanya AI untuk konsultasi strategi keuangan dan pembacaan struk belanja otomatis menggunakan Optical Character Recognition (OCR) berbasis AI.
- 🟢 **Baru - Catat Bersama (Multi-User Collaboration)**: Fitur pembukuan bersama pasangan, keluarga, atau rekan kerja dengan peran Owner dan Anggota.
- 🟢 **Baru - Manajemen Hutang & Piutang**: Modul pencatatan pinjaman, tagihan, dan histori pelunasan bertahap.
- 🟢 **Baru - Keamanan Akun Ekstra (OTP & Pemulihan Kata Sandi)**: Sistem verifikasi email OTP dan fitur Lupa Password mandiri.
- 🟢 **Baru - Formulir Masukan & Laporan Pengguna**: Pengguna dapat mengirim saran dan laporan kendala langsung ke panel admin.
- 🔵 **Peningkatan - Redesign Penuh & Teknologi Generasi Baru**: Desain UI/UX baru yang lebih bersih, responsif, dan ringan.

---

## [v2.4.0] - 2026-09-15
### Rincian Pembaruan:
- 🟢 **Baru - Rekonsiliasi Saldo & Penyesuaian Aset**: Fitur edit saldo langsung untuk mencocokkan saldo catatan dengan saldo riil perbankan/dompet tunai tanpa merusak jejak histori transaksi.
- 🔵 **Peningkatan - Audit Log Perubahan Saldo**: Pencatatan log sistem saat terjadi perubahan nilai aset secara manual.

---

## [v2.3.0] - 2026-08-20
### Rincian Pembaruan:
- 🟢 **Baru - Kategori Transaksi Kustom**: Pengguna dapat menambah, mengedit warna, dan memilih ikon unik untuk kategori pengeluaran dan pemasukan.
- 🔵 **Peningkatan - Pengelompokan Kategori Berulang**: Rekomendasi kategori otomatis berdasarkan histori input transaksi sebelumnya.

---

## [v2.2.0] - 2026-07-10
### Rincian Pembaruan:
- 🟢 **Baru - Ekspor Laporan Keuangan**: Fitur unduh laporan keuangan berkala dalam format PDF siap cetak dan lembar kerja Excel / CSV.
- 🔵 **Peningkatan - Filter Rentang Tanggal Dinamis**: Filter transaksi per hari, minggu ini, bulan ini, tahun ini, atau rentang tanggal bebas.

---

## [v2.1.0] - 2026-06-01
### Rincian Pembaruan:
- 🟢 **Baru - Pusat Bantuan & Panduan FAQ**: Dokumentasi panduan penggunaan aplikasi interaktif di halaman `/bantuan`.
- 🔵 **Peningkatan - Responsivitas Seluler**: Optimasi tabel transaksi pada layar ponsel pintar dengan scroll horizontal halus.

---

## [v2.0.0] - 2026-04-15 (Arsitektur Baru)
### Rincian Pembaruan:
- 🔵 **Peningkatan - Migrasi Kontainer Docker**: Seluruh stack aplikasi dijalankan menggunakan kontainer Docker mandiri (PHP-FPM, Nginx, PostgreSQL, Redis).
- 🔵 **Peningkatan - Basis Data PostgreSQL**: Migrasi dari basis data relasional terdahulu ke PostgreSQL 16 untuk keandalan transaksi finansial tinggi.
- 🟢 **Baru - Tema Gelap (Dark Mode)**: Dukungan tema gelap nyaman di mata dengan sakelar instan tanpa reload halaman.

---

## [v1.5.0] - 2026-02-10
### Rincian Pembaruan:
- 🟢 **Baru - Manajemen Multi-Dompet**: Dukungan pencatatan terpisah untuk Kas Tunai, Rekening Bank, dan E-Wallet (GoPay, OVO, DANA, ShopeePay).
- 🟢 **Baru - Fitur Transfer Antar Aset**: Pindahkan saldo antar rekening tanpa mempengaruhi grafik pemasukan maupun pengeluaran.

---

## [v1.0.0] - 2026-01-01 (Rilis Perdana)
### Rincian Pembaruan:
- 🟢 **Baru - Peluncuran Resmi Money Record Web**: Sistem pencatat pemasukan dan pengeluaran keuangan pribadi.
- 🟢 **Baru - Dasbor Ringkasan Saldo**: Informasi saldo bersih, total pemasukan, dan total pengeluaran bulanan.
- 🟢 **Baru - Autentikasi Pengguna**: Pendaftaran dan login akun dengan perlindungan sandi terenkripsi.

