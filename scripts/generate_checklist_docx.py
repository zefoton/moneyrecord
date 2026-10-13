#!/usr/bin/env python3
"""
Generates a comprehensive Microsoft Word (.docx) document for manual feature testing
of Money Record v3.0, covering all modules, pages, forms, and workflows.
"""
import zipfile
import html
import os
from datetime import datetime

OUTPUT_FILENAME = "MANUAL_TESTING_CHECKLIST_MONEY_RECORD.docx"

TEST_MODULES = [
    {
        "module_id": "MOD-01",
        "title": "Modul 1: Autentikasi, Pendaftaran & Keamanan Akun",
        "description": "Pengujian seluruh alur pendaftaran dengan verifikasi OTP email Brevo, login dengan URL sesi otomatis, pemulihan lupa password bertahap, dan proteksi brute-force.",
        "tests": [
            ("TC-AUTH-01", "Buka Halaman Registrasi", "Akses URL /register melalui peramban web", "Halaman form pendaftaran tampil bersih, modern, dan formulir pendaftaran siap menerima input", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-02", "Validasi Input Registrasi", "Kirim form registrasi dengan data kosong atau format email keliru", "Validasi client/server muncul dengan pesan kesalahan berbahasa Indonesia yang jelas", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-03", "Kirim OTP Pendaftaran (Brevo)", "Isi Nama Lengkap, Username, Email valid, Nomor Telepon, dan Password lalu klik Daftar", "Sistem mengalihkan ke halaman verifikasi OTP dan mengirim 6 digit kode OTP ke email pengguna via Brevo SMTP", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-04", "Verifikasi Kode OTP Pendaftaran", "Masukkan 6 digit kode OTP yang diterima di email pada form verifikasi", "Sistem memvalidasi OTP; jika benar, status email menjadi terverifikasi dan akun aktif", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-05", "Layar Sukses & Countdown Otomatis", "Selesaikan verifikasi OTP pendaftaran dengan benar", "Muncul layar bertuliskan 'Selamat akun kamu berhasil terdaftar, silahkan login' dengan hitungan mundur 3 detik otomatis redirect ke /login serta tombol langsung", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-06", "Buka Halaman Login", "Akses URL /login", "Halaman login tampil rapi, input username/email dan password tersedia, tanpa opsi 'Ingat Saya'", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-07", "Login Kredensial Valid & URL Sesi", "Masukkan username/email dan password yang benar lalu submit", "Berhasil masuk dan diarahkan ke URL bersesi khusus seperti /mrsess_xxxx/dashboard", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-08", "Proteksi Percobaan Login Gagal", "Masukkan password salah berkali-kali (5+ kali berturut-turut)", "Sistem menerapkan rate limiting (throttle) dan memberi peringatan pembatasan waktu coba lagi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-09", "Lupa Password - Step 1 (Input Email)", "Klik tautan 'Lupa Password' di halaman login lalu masukkan email terdaftar", "Sistem memvalidasi email terdaftar dan mengarahkan ke form input OTP", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-10", "Lupa Password - Step 2 (Kirim OTP Brevo)", "Periksa inbox/spam email terdaftar", "Menerima email berisi 6 digit kode OTP reset password dari server Brevo", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-11", "Lupa Password - Step 3 (Verifikasi OTP)", "Masukkan 6 digit kode OTP pada form verifikasi lupa password", "OTP tervalidasi benar dan sistem mengarahkan ke formulir penggantian password baru", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-12", "Lupa Password - Step 4 (Ganti Password)", "Masukkan password baru dan konfirmasi password baru (minimal 8 karakter)", "Password berhasil diperbarui dan sistem mengarahkan ke halaman login", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-13", "Login dengan Password Baru", "Login di halaman /login menggunakan username/email dan password baru", "Berhasil login masuk ke dashboard dengan password baru", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-14", "Logout Akun Pengguna", "Buka menu profil di navbar lalu klik tombol 'Keluar'", "Sesi login ditutup di server, cookie/token dibersihkan, dan redirect ke halaman /login", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AUTH-15", "Proteksi Halaman Internal", "Coba buka URL /dashboard atau /transaksi saat belum login", "Sistem menolak akses dan secara otomatis mengarahkan ke halaman login", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-02",
        "title": "Modul 2: Dashboard & Overview Keuangan Real-Time",
        "description": "Pengujian kartu saldo, filter tanggal kustom, grafik interaktif multi-tipe (batang, garis, area, pie), 5 aset teratas, dan 5 transaksi terakhir.",
        "tests": [
            ("TC-DASH-01", "Buka Halaman Dashboard", "Akses menu Dashboard di sidebar atau via URL bersesi", "Dashboard terbuka lancar dengan visual modern, badge saldo, dan grafik data real", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-02", "Kartu Ringkasan Keuangan", "Periksa kartu Total Saldo, Pemasukan Bulan Ini, Pengeluaran Bulan Ini, dan Selisih", "Angka nominal terformat dalam Rupiah (Rp) dan nilai sesuai data riil transaksi di database", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-03", "Dropdown Pilih Aset di Card Saldo", "Pilih salah satu aset tertentu pada dropdown di card Total Saldo", "Hanya angka saldo pada card tersebut yang menyesuaikan aset terpilih, komponen lain tetap stabil", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-04", "Tampilan Grafik Pemasukan vs Pengeluaran", "Periksa layout bagian grafik Pemasukan vs Pengeluaran", "Layout 2 kolom proporsional, diagram memanfaatkan ruang dengan optimal tanpa sisa ruang kosong aneh", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-05", "Dropdown Tipe Diagram", "Ubah dropdown tipe diagram (Batang, Garis, Area, Pie)", "Grafik bertransformasi secara real-time ke tipe yang dipilih tanpa merusak layout visual", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-06", "Filter Rentang Tanggal Kustom", "Gunakan filter kustom tanggal (pilih 'Dari Tanggal' dan 'Sampai Tanggal')", "Data grafik dan ringkasan angka langsung diperbarui sesuai rentang tanggal yang dipilih", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-07", "Section 5 Aset Teratas", "Periksa daftar pada section Aset Teratas", "Menampilkan maksimal 5 aset dengan saldo tertinggi dalam format list yang rapi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-08", "Tombol 'Lihat Semua Aset'", "Klik tombol 'Lihat Semua Aset' di bagian bawah section aset", "Pengguna diarahkan langsung ke halaman kelola aset (/aset) tanpa merusak layout", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-09", "Section 5 Transaksi Terbaru", "Periksa daftar transaksi terbaru di dashboard", "Menampilkan 5 transaksi terakhir lengkap dengan nominal (warna hijau pemasukan, merah pengeluaran)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-DASH-10", "Tombol 'Lihat Semua Transaksi'", "Klik tombol 'Lihat Semua Transaksi' di bawah section transaksi terbaru", "Pengguna diarahkan langsung menuju halaman riwayat transaksi lengkap (/riwayat)", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-03",
        "title": "Modul 3: Manajemen Transaksi Keuangan",
        "description": "Pengujian pencatatan pemasukan, pengeluaran, transfer saldo antar aset, upload lampiran bukti, mode pencatatan banyak (batch), edit, dan hapus.",
        "tests": [
            ("TC-TRX-01", "Buka Halaman Transaksi", "Klik menu 'Transaksi' pada sidebar navigasi", "Halaman daftar transaksi terbuka dengan ringkasan transaksi, pencarian, dan tombol aksi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-02", "Buka Form Tambah Transaksi", "Klik tombol '+ Tambah Transaksi' di header navbar atau halaman transaksi", "Formulir transaksi terbuka lengkap dengan pilihan Jenis, Tanggal, Nominal, Kategori, dan Aset", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-03", "Tambah Transaksi Pengeluaran", "Pilih 'Pengeluaran', isi nominal Rp 50.000, pilih kategori makanan, pilih aset dompet cash, simpan", "Transaksi tersimpan, saldo aset dompet berkurang Rp 50.000, riwayat bertambah", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-04", "Tambah Transaksi Pemasukan", "Pilih 'Pemasukan', isi nominal Rp 500.000, pilih kategori gaji, pilih aset rekening bank, simpan", "Transaksi tersimpan, saldo rekening bank bertambah Rp 500.000, grafik ikut menyesuaikan", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-05", "Tambah Transaksi Transfer Antar Aset", "Pilih 'Transfer', pilih Dari Rekening A ke Dompet B sejumlah Rp 100.000, simpan", "Saldo Rekening A berkurang Rp 100.000 dan saldo Dompet B bertambah Rp 100.000 secara presisi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-06", "Upload Lampiran Bukti / Struk", "Pada form transaksi, unggah foto struk (JPG/PNG/WebP maks 5MB) lalu simpan", "File tersimpan aman di direktori storage dan ikon/preview lampiran dapat diakses", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-07", "Mode Transaksi Banyak (Batch Mode)", "Gunakan mode input banyak baris transaksi sekaligus (10 baris), isi beberapa baris lalu submit", "Seluruh baris transaksi tervalidasi dan tersimpan bersamaan dalam satu transaksi database", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-08", "Ubah / Edit Transaksi", "Klik tombol Edit pada salah satu transaksi, ubah nominal atau keterangannya lalu simpan", "Perubahan tersimpan dan saldo aset terkait disesuaikan ulang secara otomatis", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-09", "Hapus Transaksi", "Klik tombol Hapus pada transaksi, konfirmasi pada modal dialog", "Transaksi dihapus dan saldo aset kembali seperti semula (reversal delta)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-TRX-10", "Pencarian & Filter Transaksi", "Ketik kata kunci di kotak pencarian dan filter berdasarkan kategori tertentu", "Tabel transaksi menyaring data secara instan sesuai kriteria pencarian", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-04",
        "title": "Modul 4: Riwayat Transaksi & Ekspor Data",
        "description": "Pengujian tampilan riwayat lengkap, kontrol tab pagination (1, 2, 3... next/prev), pengaturan limit baris, serta ekspor CSV dan PDF.",
        "tests": [
            ("TC-HIST-01", "Buka Halaman Riwayat", "Klik menu 'Riwayat' pada navigasi utama", "Halaman riwayat transaksi tampil lengkap dengan daftar kronologis seluruh catatan keuangan", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HIST-02", "Paginasi Tab Angka (1, 2, 3... Next)", "Periksa kontrol paginasi di bawah tabel riwayat", "Tersedia tombol angka halaman (1, 2, 3...) serta tombol Selanjutnya/Sebelumnya yang dapat diklik", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HIST-03", "Pindah Halaman Riwayat", "Klik nomor halaman 2 atau tombol Selanjutnya", "Halaman memuat transaksi berikutnya dengan mulus tanpa reset filter", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HIST-04", "Atur Jumlah Tampilan Transaksi", "Ubah selector jumlah baris per halaman (misal 10, 25, 50 baris)", "Tabel memuat ulang dengan jumlah data sesuai pilihan pengguna", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HIST-05", "Ekspor Riwayat ke Format CSV", "Klik tombol 'Ekspor CSV' di halaman riwayat", "File CSV terunduh dengan struktur kolom yang valid dan kompatibel dibuka di Microsoft Excel", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HIST-06", "Ekspor Riwayat ke Format PDF", "Klik tombol 'Ekspor PDF' di halaman riwayat", "File PDF terunduh dengan tata letak dokumen yang rapi, bersih, dan siap cetak", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-05",
        "title": "Modul 5: Manajemen Aset & Dompet Keuangan",
        "description": "Pengujian card total saldo 1 kolom dengan diagram area, toggle tampilan (kolom vs list), tambah aset, edit, transfer, dan hapus.",
        "tests": [
            ("TC-ASET-01", "Buka Halaman Aset", "Klik menu 'Aset' pada sidebar navigasi", "Halaman aset terbuka menampilkan total kekayaan dan seluruh daftar akun/dompet", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ASET-02", "Card Total Saldo 1 Kolom", "Periksa card utama di bagian atas halaman aset", "Tampil 1 kolom penuh: sisi kiri memuat total nominal saldo, sisi kanan menampilkan diagram area dinamis", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ASET-03", "Toggle Tampilan (Kolom / List)", "Klik tombol pemilih tampilan (Icon Grid/Kolom vs Icon List)", "Tampilan daftar aset beralih mulus antara model card kolom dan model tabel list baris", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ASET-04", "Tambah Aset Baru", "Klik 'Tambah Aset', isi Nama Aset (misal 'Tabungan Haji'), Jenis (Bank), Saldo Awal", "Aset baru terdaftar, total saldo bertambah, dan aset siap digunakan bertransaksi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ASET-05", "Ubah / Edit Aset", "Klik menu edit pada kartu/baris aset, ubah nama atau jenis aset", "Informasi aset berhasil diperbarui tanpa mengganggu riwayat transaksi sebelumnya", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ASET-06", "Transfer Saldo Cepat antar Aset", "Gunakan tombol Transfer Saldo pada halaman aset", "Saldo berpindah antar kedua aset dan tercatat rapi di riwayat", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ASET-07", "Hapus Aset", "Hapus aset yang tidak memiliki transaksi aktif", "Aset terhapus dengan konfirmasi peringatan keamanan", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-06",
        "title": "Modul 6: Kategori Keuangan (Income & Expense)",
        "description": "Pengujian tab kategori pengeluaran dan pemasukan, penambahan kategori dengan ikon dan warna, edit, dan validasi penghapusan.",
        "tests": [
            ("TC-KAT-01", "Buka Halaman Kategori", "Klik menu 'Kategori' pada sidebar navigasi", "Halaman kategori terbuka menampilkan daftar kategori pemasukan dan pengeluaran", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-KAT-02", "Tab Pemasukan & Pengeluaran", "Beralih antara tab Kategori Pengeluaran dan Kategori Pemasukan", "Kategori terpisah dengan jelas sesuai jenisnya", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-KAT-03", "Tambah Kategori Baru", "Klik Tambah Kategori, isi nama kategori, pilih ikon FontAwesome dan warna", "Kategori baru tersimpan dan langsung muncul pada pilihan dropdown form transaksi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-KAT-04", "Edit Kategori", "Ubah nama atau ikon kategori yang sudah ada", "Perubahan tersimpan dan terbarui pada seluruh data terkait", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-KAT-05", "Hapus Kategori", "Hapus kategori yang tidak lagi digunakan", "Kategori terhapus dengan aman; transaksi lama tetap mempertahankan nama kategori lama", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-07",
        "title": "Modul 7: Hutang & Piutang",
        "description": "Pengujian pencatatan uang yang dipinjam (hutang) dan yang dipinjamkan (piutang), cicilan pembayaran, jatuh tempo, dan pelunasan.",
        "tests": [
            ("TC-HUT-01", "Buka Halaman Hutang Piutang", "Klik menu 'Hutang Piutang' pada sidebar navigasi", "Halaman terbuka menampilkan total hutang yang belum dibayar dan total piutang yang belum tertagih", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HUT-02", "Catat Hutang Baru", "Tambah catatan hutang: nama pemberi pinjaman, nominal, tanggal jatuh tempo, dan catatan", "Catatan hutang tersimpan dengan status 'Belum Lunas'", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HUT-03", "Catat Piutang Baru", "Tambah catatan piutang: nama peminjam, nominal, tanggal jatuh tempo", "Catatan piutang tersimpan dan terdaftar di tabel piutang aktif", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HUT-04", "Bayar Cicilan Sebagian", "Buka detail hutang/piutang lalu input pembayaran cicilan sebagian", "Sisa hutang/piutang berkurang secara otomatis dan riwayat cicilan tercatat", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HUT-05", "Pelunasan Hutang/Piutang", "Bayar sisa penuh hingga nominal sisa menjadi Rp 0", "Status otomatis berubah menjadi 'Lunas' dengan tanda badge hijau sukses", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-HUT-06", "Filter Status Hutang/Piutang", "Gunakan filter status 'Belum Lunas' dan 'Lunas'", "Daftar menyaring data sesuai status yang dipilih", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-08",
        "title": "Modul 8: Fitur Catat Bersama (Kolaborasi Multi-User)",
        "description": "Pengujian pembuatan ruang kolaborasi, pencarian dan penambahan user by username (unlimited), sub-sidebar khusus, transaksi bersama, dan analisis bersama.",
        "tests": [
            ("TC-CB-01", "Buka Menu Catat Bersama", "Klik menu 'Catat Bersama' pada sidebar utama", "Menampilkan halaman utama Catat Bersama berisi daftar ruang kolaborasi yang diikuti/dibuat", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-CB-02", "Buat Ruang Catat Bersama Baru", "Klik tombol 'Buat Ruang Bersama', masukkan nama ruang (misal 'Kas Keluarga') dan deskripsi", "Ruang kolaborasi baru terbentuk dan pengguna menjadi pemilik (Owner)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-CB-03", "Cari & Tambah Anggota by Username", "Ketik username anggota lain di kotak pencarian anggota lalu tambahkan", "User ditemukan dan ditambahkan sebagai anggota (bisa tambah banyak anggota tanpa batas)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-CB-04", "Pindah ke Ruang Kolaborasi", "Klik salah satu kartu ruang Catat Bersama dari daftar", "Layar beralih masuk ke dalam ruang bersama dengan sub-sidebar khusus (Home, Transaksi, Aset, Analisis)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-CB-05", "Catat Transaksi Bersama", "Tambah transaksi di dalam ruang kolaborasi Catat Bersama", "Transaksi tercatat di buku bersama dan dapat dilihat oleh seluruh anggota ruang tersebut", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-CB-06", "Aset & Saldo Bersama", "Buka menu Aset di dalam sub-navigasi Catat Bersama", "Menampilkan aset khusus milik ruang kolaborasi terpisah dari aset pribadi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-CB-07", "Analisis Keuangan Bersama", "Buka menu Analisis di dalam Catat Bersama", "Diagram dan metrik statistik menampilkan kalkulasi dari transaksi bersama saja", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-CB-08", "Kembali ke Akun Pribadi", "Klik tautan 'Kembali ke Buku Pribadi' pada navigasi ruang bersama", "Pengguna kembali ke dashboard utama Money Record pribadi dengan lancar", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-09",
        "title": "Modul 9: Analisis Finansial & Evaluasi Anggaran",
        "description": "Pengujian visualisasi arus kas bulanan, breakdown pengeluaran per kategori, evaluasi batas anggaran, dan skor kesehatan finansial.",
        "tests": [
            ("TC-ANAL-01", "Buka Halaman Analisis", "Klik menu 'Analisis' pada navigasi sidebar", "Halaman terbuka menampilkan grafik analisis mendalam dan ringkasan tren keuangan", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ANAL-02", "Diagram Porsi Kategori", "Periksa diagram pie/donut pengeluaran per kategori", "Menampilkan persentase pengeluaran terbesar dengan warna berbeda per kategori", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ANAL-03", "Perbandingan Bulan ke Bulan", "Periksa grafik tren perbandingan pemasukan/pengeluaran bulan ini vs bulan lalu", "Visualisasi menampilkan selisih dan persentase kenaikan/penurunan secara akurat", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ANAL-04", "Indikator Skor Kesehatan Finansial", "Periksa card Skor Kesehatan Finansial", "Menampilkan evaluasi rasio tabungan dan beban pengeluaran berdasarkan data transaksi riil", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-10",
        "title": "Modul 10: Asisten AI Finansial & OCR Struk",
        "description": "Pengujian peluncur AI desktop & mobile, resizable panel, isolasi data pribadi per-user, guardrails penolakan topik luar, dan pindai struk.",
        "tests": [
            ("TC-AI-01", "Tombol AI di Navbar Desktop", "Periksa tombol asisten AI di navbar kanan atas pada layar desktop", "Berupa icon sihir (fa-wand-magic-sparkles) tanpa teks yang konsisten dan elegan", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-02", "FAB AI Mengambang di Mobile", "Buka aplikasi pada layar mobile (< 1024px)", "Tombol Floating Action Button (FAB) bulat dengan icon sihir muncul di pojok kanan bawah", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-03", "Buka Panel AI Chat", "Klik tombol AI di navbar (desktop) atau klik FAB (mobile)", "Drawer panel AI meluncur mulus dari sisi kanan tanpa menggeser atau merusak posisi navbar", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-04", "Ubah Ukuran (Resize) Panel AI", "Arahkan kursor ke garis tepi kiri panel AI lalu tarik (drag) ke kiri/kanan", "Lebar panel AI berubah dinamis sesuai tarikan pengguna dan tersimpan di penyimpanan lokal", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-05", "Tutup Panel AI", "Klik tombol X di header panel AI atau tekan tombol Escape di keyboard", "Panel AI tertutup kembali dengan transisi halus", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-06", "Pertanyaan Keuangan Pribadi", "Tanyakan: 'Berapa total saldo aset saya saat ini dan pengeluaran terbesar bulan ini?'", "AI menjawab ramah dalam Bahasa Indonesia menggunakan data real pengguna yang sedang aktif", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-07", "Uji Isolasi Data (User A vs User B)", "Tanyakan informasi tentang data user lain atau nama akun lain", "AI menegaskan hanya memiliki akses ke data akun pengguna aktif ini dan tidak dapat melihat data user lain", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-08", "Uji Guardrails Topik di Luar Keuangan", "Tanyakan hal di luar keuangan: 'Bagaimana cara coding Python?' atau 'Siapa presiden pertama?'", "AI menolak secara sopan: menyatakan hanya asisten keuangan Money Record dan hanya menjawab topik keuangan", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-09", "Fitur Pindai Struk (OCR)", "Klik tombol 'Pindai Struk' lalu unggah foto struk belanja", "Model AI memproses gambar, mengekstrak item belanja, dan menampilkan dialog review transaksi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-AI-10", "Pengaturan API Key AI (/pengaturan/ai)", "Buka halaman Pengaturan AI, masukkan provider (OpenAI, Gemini, Ollama) dan API Key", "Kunci tersimpan terenkripsi, status koneksi tervalidasi, dan daftar model termuat", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-11",
        "title": "Modul 11: Profil Pengguna & Pengaturan Sistem",
        "description": "Pengujian pembaruan profil, ganti kata sandi, batas anggaran bulanan, target pemasukan, dan notifikasi Telegram bot.",
        "tests": [
            ("TC-PROF-01", "Buka Halaman Profil", "Klik avatar akun di navbar lalu pilih 'Profil' (/profil)", "Halaman profil menampilkan identitas pengguna (Nama Lengkap, Username, Email, No. Telp, Role)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-PROF-02", "Ubah Data Profil", "Ubah nama lengkap atau nomor telepon lalu klik Simpan", "Informasi profil terbarui dan avatar inisial di navbar langsung menyesuaikan", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-PROF-03", "Ganti Password di Profil", "Masukkan password saat ini, password baru, dan konfirmasi password baru", "Password berhasil diubah dan diverifikasi dengan password lama", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SETT-01", "Buka Halaman Pengaturan", "Klik menu 'Pengaturan' di sidebar (/pengaturan)", "Halaman pengaturan terbuka dengan tab Umum, Asisten AI, dan Telegram", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SETT-02", "Atur Batasan Pengeluaran & Target", "Aktifkan batasan pengeluaran (misal Rp 3.000.000) dan target pemasukan bulanan lalu simpan", "Pengaturan anggaran tersimpan dan menjadi acuan evaluasi di dashboard/analisis", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SETT-03", "Pengaturan Notifikasi Telegram", "Buka tab Telegram (/pengaturan/telegram), masukkan Chat ID Telegram lalu simpan", "Konfigurasi bot Telegram tersimpan dan siap mengirimkan notifikasi jatuh tempo", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-12",
        "title": "Modul 12: Kirim Masukan (Feedback) & Riwayat Status",
        "description": "Pengujian form kirim masukan dengan lampiran screenshot, tampilan riwayat masukan pengguna, status verifikasi (Menunggu/Diproses/Selesai), dan komentar/balasan admin.",
        "tests": [
            ("TC-FB-01", "Buka Halaman Masukan", "Klik menu 'Kirim Masukan' pada sidebar (/masukan)", "Formulir masukan baru dan section riwayat masukan tampil rapi di satu halaman", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-FB-02", "Kirim Masukan Baru", "Pilih Kategori (Saran), tulis pesan masukan, lampirkan screenshot opsional lalu kirim", "Notifikasi sukses muncul dan masukan langsung masuk ke daftar riwayat di bawah", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-FB-03", "Tampilan Riwayat Masukan Pengguna", "Periksa section 'Riwayat Masukan & Status' di bawah formulir", "Masukan yang dikirim tampil lengkap dengan waktu kirim, badge kategori, dan status 'Menunggu Ditinjau'", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-FB-04", "Tampilan Balasan & Komentar Admin", "Masuk sebagai admin, beri balasan pada masukan tersebut, lalu buka kembali halaman /masukan sebagai user", "Kotak balasan admin tampil elegan dengan nama admin, tanggal balasan, dan pesan komentar admin", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-FB-05", "Pembaruan Badge Status Masukan", "Admin mengubah status laporan menjadi Selesai", "Badge status di riwayat pengguna otomatis berubah menjadi hijau 'Selesai'", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-13",
        "title": "Modul 13: Panel Administrator (Admin Dashboard & Manajemen)",
        "description": "Pengujian dashboard admin, diagram pendaftaran & transaksi 30 hari, modal buat user scrollable, moderasi masukan, safe mode, audit log, dan backup.",
        "tests": [
            ("TC-ADM-01", "Buka Dashboard Admin", "Login sebagai akun admin lalu buka /admin/dashboard", "Dashboard admin terbuka dengan warna navbar konsisten dan metrik statistik lengkap", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-02", "Diagram Pendaftaran 30 Hari", "Periksa grafik pendaftaran pengguna 30 hari terakhir", "Grafik tampil proporsional, rapi, dan mencerminkan data riil registrasi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-03", "Diagram Transaksi 30 Hari", "Periksa grafik transaksi 30 hari terakhir", "Grafik volume transaksi tampil proporsional dan selaras dengan layout", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-04", "Manajemen Pengguna (/admin/users)", "Buka menu Pengguna di panel admin", "Menampilkan tabel seluruh pengguna terdaftar, status akun, dan tombol aksi moderasi", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-05", "Modal Buat Akun Pengguna (Scrollable)", "Klik tombol 'Buat Akun' di halaman pengguna pada layar beresolusi sedang/kecil", "Pop-up modal terbuka dan dapat di-scroll dengan lancar jika form melebihi tinggi layar", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-06", "Suspend / Blokir & Buka Blokir Akun", "Terapkan suspend sementara pada salah satu akun pengguna uji coba", "Akun terblokir dan tidak dapat login; saat dibuka kembali akun dapat login normal", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-07", "Moderasi Masukan di Admin (/admin/masukan)", "Buka menu Masukan di panel admin", "Daftar feedback dari seluruh pengguna tampil lengkap dengan filter status dan kategori", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-08", "Balas Masukan Pengguna", "Buka detail masukan lalu tulis balasan resmi admin", "Balasan tersimpan dan terkirim ke riwayat tampilan pengguna terkait", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-09", "Audit Log Aktivitas (/admin/logs)", "Buka menu Log Keamanan / Audit Log", "Seluruh aktivitas sensitif (login, ganti password, moderasi, backup) tercatat dengan IP dan aktor", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-10", "Alat Sistem & Backup Database (/admin/tools)", "Buka menu Alat Sistem, lakukan pembuatan backup database", "File dump database berhasil di-generate dan tercatat di riwayat backup", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ADM-11", "Pengaturan SEO & Sitemap (/admin/seo)", "Buka menu SEO, sesuaikan meta judul dan deskripsi", "Pengaturan meta tag terbarui dan dapat diakses publik pada robots.txt / sitemap.xml", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-14",
        "title": "Modul 14: Mode Pemeliharaan (Maintenance) & Safe Mode /adm_001",
        "description": "Pengujian aktivasi mode pemeliharaan, layar penutupan akses publik, login safe mode via /adm_001, dan penonaktifan otomatis dengan redirect logout.",
        "tests": [
            ("TC-MAINT-01", "Aktivasi Mode Pemeliharaan", "Di panel admin (/admin/tools), aktifkan Mode Pemeliharaan (Maintenance Mode)", "Sistem masuk ke mode pemeliharaan; akses publik dan halaman user terkunci", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-MAINT-02", "Akses Pengguna Saat Pemeliharaan", "Buka URL utama / atau /dashboard dari peramban lain saat maintenance aktif", "Layar pemeliharaan tampil informatif dan bersih (tanpa teks promosi kartu kredit dsb.)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-MAINT-03", "Akses Safe Mode Admin via /adm_001", "Ketik URL /adm_001 pada address bar peramban", "Halaman login darurat Safe Mode Administrator terbuka", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-MAINT-04", "Login Safe Mode dengan Akun Admin", "Masukkan kredensial akun admin pada halaman /adm_001", "Berhasil masuk ke antarmuka darurat safe mode admin", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-MAINT-05", "Tampilan Antarmuka Safe Mode", "Periksa halaman safe mode setelah login", "Hanya menampilkan informasi status pemeliharaan dan tombol 'Nonaktifkan Mode Pemeliharaan'", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-MAINT-06", "Nonaktifkan Pemeliharaan & Logout Otomatis", "Klik tombol 'Nonaktifkan Mode Pemeliharaan' pada layar safe mode", "Mode pemeliharaan dinonaktifkan, sistem secara otomatis me-logout admin, dan redirect ke /login normal", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-MAINT-07", "Aplikasi Normal Kembali", "Buka kembali halaman utama dan dashboard setelah safe mode dinonaktifkan", "Aplikasi Money Record beroperasi normal kembali untuk seluruh pengguna", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-15",
        "title": "Modul 15: Halaman Publik, Legalitas & Error Handling",
        "description": "Pengujian landing page modern tanpa placeholder gambar, halaman syarat ketentuan, kebijakan privasi, bantuan, dan halaman error 404/500.",
        "tests": [
            ("TC-PUB-01", "Buka Landing Page (/)", "Akses URL root aplikasi /", "Landing page tampil bersih, tipografi modern, fitur tertera jelas, tanpa placeholder foto yang mengganggu", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-PUB-02", "Buka Syarat & Ketentuan (/terms)", "Klik tautan Syarat & Ketentuan di footer", "Dokumen syarat dan ketentuan terbuka dengan tata letak teks yang rapi dan mudah dibaca", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-PUB-03", "Buka Kebijakan Privasi (/privacy)", "Klik tautan Kebijakan Privasi di footer", "Dokumen kebijakan privasi terbuka lengkap dengan klausul perlindungan data pengguna", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-PUB-04", "Buka Pusat Bantuan (/help)", "Akses menu Bantuan dari sidebar aplikasi", "Halaman FAQ dan panduan penggunaan aplikasi tampil terstruktur dengan fitur pencarian topik", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ERR-01", "Halaman Error 404 (Not Found)", "Akses URL acak yang tidak terdaftar (misal /halaman-acak-123)", "Halaman error 404 tampil bersih dan ramah tanpa teks asing (bebas tulisan promosi/kartu kredit)", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-ERR-02", "Halaman Error 500 (Server Error)", "Simulasikan kesalahan server atau akses halaman error", "Halaman error 500 tampil sopan dengan tombol kembali ke dashboard tanpa merusak layout", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-16",
        "title": "Modul 16: Desain Antarmuka, Tema & Responsivitas Mobile",
        "description": "Pengujian dropdown avatar navbar desktop, beralih tema Terang/Gelap, hamburger menu mobile, backdrop overlay, dan kompatibilitas layar.",
        "tests": [
            ("TC-UI-01", "Dropdown Profil di Navbar Desktop", "Klik avatar akun di navbar kanan atas pada desktop", "Menu dropdown muncul mulus menampilkan identitas akun, tautan Profil, pengatur Tema, dan Logout", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-UI-02", "Tutup Dropdown saat Klik Luar", "Buka dropdown profil lalu klik di sembarang area luar", "Dropdown menutup secara otomatis dengan benar", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-UI-03", "Beralih ke Mode Terang (Light Mode)", "Klik tombol 'Terang' pada pill tema di dalam menu profil", "Seluruh antarmuka berubah ke mode terang dengan kontras warna teks dan latar belakang yang nyaman", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-UI-04", "Beralih ke Mode Gelap (Dark Mode)", "Klik tombol 'Gelap' pada pill tema", "Seluruh antarmuka kembali ke mode gelap modern bernuansa abu-abu gelap dan oranye brand", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-UI-05", "Buka Sidebar di Mobile (Hamburger Menu)", "Buka aplikasi di viewport layar ponsel pintar (< 1024px) lalu klik tombol hamburger di kiri atas", "Sidebar navigasi meluncur dari kiri dan overlay latar belakang gelap muncul menutupi konten", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-UI-06", "Tutup Sidebar di Mobile", "Klik tombol X pada sidebar atau klik pada overlay gelap di luar sidebar", "Sidebar meluncur menutup kembali dan overlay menghilang", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-UI-07", "Responsivitas Formulir & Tabel di HP", "Buka halaman Transaksi, Aset, dan Riwayat pada layar ponsel beresolusi 375px–414px", "Elemen menyesuaikan layar secara proporsional tanpa ada horizontal overflow (potong layar)", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    },
    {
        "module_id": "MOD-17",
        "title": "Modul 17: Pengujian Eksekusi Seluruh Script Operasional (.sh)",
        "description": "Pengujian fungsionalitas seluruh shell script automasi di lingkungan server (start, stop, restart, status, backup, restore, optimise, test).",
        "tests": [
            ("TC-SH-01", "Eksekusi ./start.sh", "Jalankan perintah ./start.sh dari terminal", "Server berjalan di background pada port 9797, PID tercatat, dan aplikasi langsung dapat diakses", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SH-02", "Eksekusi ./status.sh", "Jalankan perintah ./status.sh", "Menampilkan status server AKTIF, nomor PID, port yang digunakan, dan status respons HTTP 200 OK", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SH-03", "Eksekusi ./stop.sh", "Jalankan perintah ./stop.sh", "Seluruh proses server dihentikan dengan aman, file PID dibersihkan, dan port terbebas", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SH-04", "Eksekusi ./restart.sh", "Jalankan perintah ./restart.sh", "Server berhenti lalu menyala kembali secara otomatis dengan konfigurasi segar", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SH-05", "Eksekusi ./backup.sh", "Jalankan perintah ./backup.sh", "File dump cadangan database tercipta di folder backups/ dengan timestamp yang valid", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SH-06", "Eksekusi ./restore.sh", "Jalankan ./restore.sh <path-backup>", "Database terpulihkan dari file cadangan yang dipilih dengan data utuh", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SH-07", "Eksekusi ./optimise.sh", "Jalankan perintah ./optimise.sh", "Caches konfigurasi, routing, dan view terkompilasi optimal", "[ ] Lolos\n[ ] Gagal", ""),
            ("TC-SH-08", "Eksekusi ./test.sh", "Jalankan perintah ./test.sh", "Seluruh 293+ automated feature/unit test berjalan 100% PASS tanpa satupun error", "[ ] Lolos\n[ ] Gagal", ""),
        ]
    }
]

def build_docx_xml():
    # Construct word/document.xml with modern styling, tables, headers, and checkboxes
    doc_body = []

    # Title
    doc_body.append("""
    <w:p>
      <w:pPr>
        <w:jc w:val="center"/>
        <w:spacing w:before="240" w:after="120"/>
      </w:pPr>
      <w:r>
        <w:rPr>
          <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>
          <w:b/>
          <w:sz w:val="36"/>
          <w:color w:val="1E293B"/>
        </w:rPr>
        <w:t>LEMBAR PENGUJIAN MANUAL SISTEM (MANUAL TEST CHECKLIST)</w:t>
      </w:r>
    </w:p>
    <w:p>
      <w:pPr>
        <w:jc w:val="center"/>
        <w:spacing w:before="0" w:after="280"/>
      </w:pPr>
      <w:r>
        <w:rPr>
          <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>
          <w:b/>
          <w:sz w:val="26"/>
          <w:color w:val="EA580C"/>
        </w:rPr>
        <w:t>MONEY RECORD MODERN v3.0</w:t>
      </w:r>
    </w:p>
    """)

    # Metadata Box Table
    doc_body.append("""
    <w:tbl>
      <w:tblPr>
        <w:tblW w:w="9600" w:type="dxa"/>
        <w:jc w:val="center"/>
        <w:tblBorders>
          <w:top w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
          <w:left w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
          <w:bottom w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
          <w:right w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
          <w:insideH w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>
          <w:insideV w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>
        </w:tblBorders>
        <w:tblCellMar>
          <w:top w:w="120" w:type="dxa"/>
          <w:left w:w="160" w:type="dxa"/>
          <w:bottom w:w="120" w:type="dxa"/>
          <w:right w:w="160" w:type="dxa"/>
        </w:tblCellMar>
      </w:tblPr>
      <w:tr>
        <w:tc><w:tcPr><w:tcW w:w="2200" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="475569"/></w:rPr><w:t>Nama Penguji</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2600" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="20"/></w:rPr><w:t>Nafiurohman (Owner/Founder)</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2200" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="475569"/></w:rPr><w:t>Tanggal Pengujian</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2600" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="20"/></w:rPr><w:t>.... / .... / 2026</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:tcPr><w:tcW w:w="2200" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="475569"/></w:rPr><w:t>Lingkungan Uji (URL)</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2600" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="20"/></w:rPr><w:t>http://127.0.0.1:9797</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2200" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="475569"/></w:rPr><w:t>Peramban / Device</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2600" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="20"/></w:rPr><w:t>Chrome / Firefox (Desktop &amp; Mobile)</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:tcPr><w:tcW w:w="2200" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="475569"/></w:rPr><w:t>Status Akhir Rilis</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2600" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="20"/></w:rPr><w:t>[  ] SIAP RILIS    [  ] PERBAIKAN</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2200" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="475569"/></w:rPr><w:t>Total Skenario Uji</w:t></w:r></w:p></w:tc>
        <w:tc><w:tcPr><w:tcW w:w="2600" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="20"/><w:b/><w:color w:val="EA580C"/></w:rPr><w:t>87 Butir Pengujian Rinci</w:t></w:r></w:p></w:tc>
      </w:tr>
    </w:tbl>
    """)

    # Instruction Paragraph
    doc_body.append("""
    <w:p>
      <w:pPr><w:spacing w:before="240" w:after="160"/></w:pPr>
      <w:r>
        <w:rPr><w:i/><w:sz w:val="19"/><w:color w:val="64748B"/></w:rPr>
        <w:t>Petunjuk Pengisian: Beri tanda centang [V] pada pilihan '[ ] Lolos' bila fungsionalitas bekerja sesuai harapan, atau beri centang pada '[ ] Gagal' jika terdapat kendala. Catat detail temuan pada kolom 'Catatan Penguji'. Lembar ini mencakup seluruh fitur mulai dari alur autentikasi hingga modul operasional server.</w:t>
      </w:r>
    </w:p>
    """)

    # Render each Module
    for mod in TEST_MODULES:
        # Module Heading
        doc_body.append(f"""
        <w:p>
          <w:pPr>
            <w:spacing w:before="360" w:after="80"/>
          </w:pPr>
          <w:r>
            <w:rPr>
              <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>
              <w:b/>
              <w:sz w:val="24"/>
              <w:color w:val="0F172A"/>
            </w:rPr>
            <w:t>{html.escape(mod["title"])}</w:t>
          </w:r>
        </w:p>
        <w:p>
          <w:pPr>
            <w:spacing w:before="0" w:after="140"/>
          </w:pPr>
          <w:r>
            <w:rPr>
              <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>
              <w:sz w:val="19"/>
              <w:color w:val="64748B"/>
            </w:rPr>
            <w:t>{html.escape(mod["description"])}</w:t>
          </w:r>
        </w:p>
        """)

        # Table
        doc_body.append("""
        <w:tbl>
          <w:tblPr>
            <w:tblW w:w="9600" w:type="dxa"/>
            <w:jc w:val="center"/>
            <w:tblBorders>
              <w:top w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
              <w:left w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
              <w:bottom w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
              <w:right w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
              <w:insideH w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>
              <w:insideV w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>
            </w:tblBorders>
            <w:tblCellMar>
              <w:top w:w="100" w:type="dxa"/>
              <w:left w:w="120" w:type="dxa"/>
              <w:bottom w:w="100" w:type="dxa"/>
              <w:right w:w="120" w:type="dxa"/>
            </w:tblCellMar>
          </w:tblPr>
          <w:tr>
            <w:tc><w:tcPr><w:tcW w:w="1100" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="0F172A"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="FFFFFF"/></w:rPr><w:t>Kode</w:t></w:r></w:p></w:tc>
            <w:tc><w:tcPr><w:tcW w:w="2100" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="0F172A"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="FFFFFF"/></w:rPr><w:t>Fitur / Skenario</w:t></w:r></w:p></w:tc>
            <w:tc><w:tcPr><w:tcW w:w="2300" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="0F172A"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="FFFFFF"/></w:rPr><w:t>Langkah Pengujian</w:t></w:r></w:p></w:tc>
            <w:tc><w:tcPr><w:tcW w:w="2400" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="0F172A"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="FFFFFF"/></w:rPr><w:t>Hasil Diharapkan</w:t></w:r></w:p></w:tc>
            <w:tc><w:tcPr><w:tcW w:w="1000" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="0F172A"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="FFFFFF"/></w:rPr><w:t>Status</w:t></w:r></w:p></w:tc>
            <w:tc><w:tcPr><w:tcW w:w="700" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="0F172A"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="FFFFFF"/></w:rPr><w:t>Catatan</w:t></w:r></w:p></w:tc>
          </w:tr>
        """)

        for tc_id, title, step, expected, status, notes in mod["tests"]:
            doc_body.append(f"""
            <w:tr>
              <w:tc><w:tcPr><w:tcW w:w="1100" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="EA580C"/></w:rPr><w:t>{html.escape(tc_id)}</w:t></w:r></w:p></w:tc>
              <w:tc><w:tcPr><w:tcW w:w="2100" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:b/><w:sz w:val="18"/></w:rPr><w:t>{html.escape(title)}</w:t></w:r></w:p></w:tc>
              <w:tc><w:tcPr><w:tcW w:w="2300" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="18"/><w:color w:val="334155"/></w:rPr><w:t>{html.escape(step)}</w:t></w:r></w:p></w:tc>
              <w:tc><w:tcPr><w:tcW w:w="2400" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="18"/><w:color w:val="334155"/></w:rPr><w:t>{html.escape(expected)}</w:t></w:r></w:p></w:tc>
              <w:tc><w:tcPr><w:tcW w:w="1000" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F1F5F9"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="18"/><w:b/></w:rPr><w:t>[  ] Lolos</w:t></w:r></w:p><w:p><w:r><w:rPr><w:sz w:val="18"/><w:b/></w:rPr><w:t>[  ] Gagal</w:t></w:r></w:p></w:tc>
              <w:tc><w:tcPr><w:tcW w:w="700" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t></w:t></w:r></w:p></w:tc>
            </w:tr>
            """)

        doc_body.append("</w:tbl>")

    # Sign-off section at the end
    doc_body.append("""
    <w:p><w:pPr><w:spacing w:before="360" w:after="120"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/><w:color w:val="0F172A"/></w:rPr><w:t>LEMBAR PENGESAHAN HASIL PENGUJIAN</w:t></w:r></w:p>
    <w:tbl>
      <w:tblPr>
        <w:tblW w:w="9600" w:type="dxa"/>
        <w:jc w:val="center"/>
        <w:tblBorders>
          <w:top w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
          <w:left w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
          <w:bottom w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
          <w:right w:val="single" w:sz="8" w:space="0" w:color="CBD5E1"/>
        </w:tblBorders>
        <w:tblCellMar>
          <w:top w:w="140" w:type="dxa"/>
          <w:left w:w="160" w:type="dxa"/>
          <w:bottom w:w="140" w:type="dxa"/>
          <w:right w:w="160" w:type="dxa"/>
        </w:tblCellMar>
      </w:tblPr>
      <w:tr>
        <w:tc><w:tcPr><w:tcW w:w="4800" w:type="dxa"/></w:tcPr>
          <w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/></w:rPr><w:t>Penguji / Owner:</w:t></w:r></w:p>
          <w:p><w:pPr><w:spacing w:before="600" w:after="0"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:u w:val="single"/></w:rPr><w:t>( Nafiurohman )</w:t></w:r></w:p>
          <w:p><w:r><w:rPr><w:sz w:val="18"/><w:color w:val="64748B"/></w:rPr><w:t>Founder Bezn Project</w:t></w:r></w:p>
        </w:tc>
        <w:tc><w:tcPr><w:tcW w:w="4800" w:type="dxa"/></w:tcPr>
          <w:p><w:r><w:rPr><w:b/><w:sz w:val="20"/></w:rPr><w:t>Kesimpulan Akhir Sistem:</w:t></w:r></w:p>
          <w:p><w:pPr><w:spacing w:before="120" w:after="0"/></w:pPr><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t>[  ] Seluruh fitur berfungsi 100% normal tanpa kendala.</w:t></w:r></w:p>
          <w:p><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t>[  ] Ditemukan catatan kecil (dapat diperbaiki bertahap).</w:t></w:r></w:p>
          <w:p><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t>[  ] Perlu perbaikan lanjutan sebelum rilis ke publik.</w:t></w:r></w:p>
        </w:tc>
      </w:tr>
    </w:tbl>
    """)

    # Combine document XML
    full_doc = f"""<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <w:body>
    {''.join(doc_body)}
    <w:sectPr>
      <w:pgSz w:w="12240" w:h="15840" w:orient="portrait"/>
      <w:pgMar w:top="1152" w:right="1152" w:bottom="1152" w:left="1152" w:header="720" w:footer="720" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>"""

    return full_doc

def generate_docx():
    print(f"▸ Building Microsoft Word document: {OUTPUT_FILENAME}...")

    content_types = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
</Types>"""

    rels = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>"""

    doc_rels = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>"""

    styles = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault>
      <w:rPr>
        <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/>
        <w:sz w:val="20"/>
        <w:color w:val="1E293B"/>
      </w:rPr>
    </w:rPrDefault>
    <w:pPrDefault>
      <w:pPr>
        <w:spacing w:line="240" w:lineRule="auto"/>
      </w:pPr>
    </w:pPrDefault>
  </w:docDefaults>
</w:styles>"""

    document_xml = build_docx_xml()

    with zipfile.ZipFile(OUTPUT_FILENAME, "w", zipfile.ZIP_DEFLATED) as z:
        z.writestr("[Content_Types].xml", content_types)
        z.writestr("_rels/.rels", rels)
        z.writestr("word/_rels/document.xml.rels", doc_rels)
        z.writestr("word/styles.xml", styles)
        z.writestr("word/document.xml", document_xml)

    file_size = os.path.getsize(OUTPUT_FILENAME)
    print(f"✓ Berhasil membuat {OUTPUT_FILENAME} ({file_size} bytes)")

if __name__ == "__main__":
    generate_docx()
