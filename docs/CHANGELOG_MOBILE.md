# Catatan Rilis & Riwayat Versi Money Record Mobile

Dokumen ini mencatat seluruh riwayat pembaruan, evolusi fitur, perbaikan, dan peningkatan performa aplikasi mobile **Money Record** (Android & iOS) dari versi awal v1.0.0 hingga versi rilis terkini v1.5.6.

---

## [v1.5.6] - 2026-11-04 (Rilis Terbaru)
### Sorotan Utama:
Fitur In-App Auto Update otomatis dari server web, Notifikasi Pengingat Rutin Harian (07.30 & 19.30), serta penyempurnaan alur terima dan potong saldo Catat Bersama.

### Rincian Pembaruan:
- 🟢 **Baru - In-App Auto Update**: Aplikasi otomatis mendeteksi rilis APK versi terbaru saat admin mengunggahnya di web, menampilkan lencana panah pembaruan (↑), peringatan ukuran berkas, dan dialog progres bar unduhan real-time.
- 🟢 **Baru - Pengingat Rutin Harian (07.30 & 19.30)**:
  - Pagi (07.30): *"Selamat Pagi! ☀️ Jangan lupa mengingat transaksimu hari ini dan catat di Money Record by Zefoton Technologies."*
  - Malam (19.30): *"Selamat Malam! 🌙 Jangan lupa untuk mencatat pengeluaran atau pemasukanmu hari ini agar semua tersimpan rapi dan bisa kamu analisis kapan saja di Money Record."*
  - Mengikuti zona waktu lokal perangkat pengguna secara presisi (mendukung format jam 12-jam dan 24-jam).
- 🟢 **Baru - Sakelar Pengingat di Profil**: Pengguna bebas mengaktifkan atau menonaktifkan notifikasi pengingat harian kapan saja melalui sakelar di halaman Profil.
- 🟢 **Baru - Filter Anggota Buku Kas Bersama**: Dropdown permintaan dana hanya memuat anggota dalam buku kas bersama terkait (`$otherMembers`).
- 🟢 **Baru - Pemilihan Aset Saat Terima Permintaan**: Penerima permintaan dana dapat memilih aset pribadi miliknya yang akan dipotong sebelum saldo kas bersama bertambah.
- 🔵 **Peningkatan - Pencegahan Unduh Saat Offline**: Aplikasi otomatis memblokir usaha pembaruan saat ponsel offline dan menampilkan dialog informasi untuk menghubungkan internet.
- 🔵 **Peningkatan - Sentralisasi AppConfig**: Pengaturan versi (`1.5.6`), Base URL (`https://moneyrecord.app`), dan lokasi unduhan APK disatukan di `lib/config/app_config.dart`.

---

## [v1.5.4] - 2026-10-31
### Rincian Pembaruan:
- 🟢 **Baru - Grafik Arus Kas Visual**: Area chart interaktif di dasbor mobile yang memvisualisasikan tren pemasukan vs pengeluaran bulan berjalan.
- 🔵 **Peningkatan - Offline-First & Auto-Sync**: Transaksi yang dicatat saat perangkat tidak memiliki koneksi internet otomatis disimpan dalam antrean lokal dan diunggah ke server saat koneksi internet kembali pulih.
- 🔵 **Peningkatan - Kustomisasi Ikon Kategori**: Tampilan ikon kategori transaksi yang lebih tajam dan beragam.

---

## [v1.5.0] - 2026-10-27
### Rincian Pembaruan:
- 🟢 **Baru - Tanya AI Assistant Mobile**: Antarmuka obrolan pintar untuk konsultasi anggaran keuangan dan analisis transaksi langsung dari genggaman.
- 🟢 **Baru - Desain UI Liquid Glass**: Tampilan modern dengan efek blur kaca halus serta dukungan penuh Tema Gelap (Dark Mode) dan Tema Terang.
- 🟢 **Baru - Manajemen Multi-Aset**: Kelola aset kas tunai, rekening bank, dan e-wallet secara terpisah.

---

## [v1.4.0] - 2026-10-25
### Rincian Pembaruan:
- 🟢 **Baru - Buku Kas Catat Bersama**: Buat ruang pencatatan bersama dan undang anggota melalui username atau email.
- 🟢 **Baru - Pusat Notifikasi Real-time**: Lencana lonceng notifikasi untuk memantau undangan buku kas masuk dan pengumuman admin.
- 🔵 **Peningkatan - Enkripsi API Token JWT**: Pengamanan transmisi token sesi dengan proteksi berlapis.

---

## [v1.3.0] - 2026-10-20
### Rincian Pembaruan:
- 🟢 **Baru - Modul Hutang & Piutang**: Catat pinjaman dan tagihan beserta tanggal jatuh tempo langsung di ponsel.
- 🔵 **Peningkatan - Filter Riwayat Transaksi**: Pencarian transaksi berdasarkan rentang tanggal, kategori, dan dompet sumber dana.

---

## [v1.2.0] - 2026-10-15
### Rincian Pembaruan:
- 🟢 **Baru - Sensor Saldo (Privacy Mode)**: Tombol mata di dasbor untuk menyamarkan nominal saldo saat membuka aplikasi di tempat umum.
- 🟢 **Baru - Manajemen Kategori Kustom**: Tambah dan atur nama serta jenis kategori pengeluaran/pemasukan.

---

## [v1.1.0] - 2026-10-10
### Rincian Pembaruan:
- 🔵 **Peningkatan - Penyimpanan Kredensial Terenkripsi**: Pengamanan kredensial lokal pengguna menggunakan SharedPreferences terenkripsi.
- 🔵 **Peningkatan - Format Mata Uang IDR**: Standardisasi tampilan angka Rupiah dengan pemisah ribuan titik.
- 🟢 **Perbaikan - Stabilitas Koneksi Jaringan**: Penanganan timeout HTTP yang lebih tangguh pada sinyal lemah.

---

## [v1.0.0] - 2026-10-04 (Rilis Perdana)
### Rincian Pembaruan:
- 🟢 **Baru - Peluncuran Resmi Money Record Mobile**: Aplikasi mobile resmi untuk pencatatan keuangan harian yang ringan dan cepat.
- 🟢 **Baru - Dasbor Ringkasan Saldo**: Informasi saldo bersih, total pemasukan, dan total pengeluaran bulanan.
- 🟢 **Baru - Entri Transaksi Instan**: Formulir pencatatan pemasukan dan pengeluaran cepat dengan pemilihan dompet.
- 🟢 **Baru - Autentikasi Pengguna Terintegrasi**: Masuk dan daftar akun yang tersinkronisasi langsung dengan server Money Record.

