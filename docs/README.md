# Dokumentasi Resmi Money Record (Web & Mobile)

Selamat datang di dokumentasi resmi **Money Record** — platform manajemen dan pencatatan keuangan pribadi serta kolaboratif modern berbasis web dan aplikasi mobile.

---

## 1. Ikhtisar Sistem (System Overview)

Money Record dirancang untuk menyederhanakan pencatatan finansial harian, memberikan analisis arus kas otomatis, menyediakan fitur kolaborasi buku kas bersama (*Catat Bersama*), serta asisten finansial cerdas berbasis kecerdasan buatan (AI).

### Fitur Utama:
- **Pencatatan Cepat & Multi-Aset**: Kelola dompet tunai, rekening bank, tabungan, dan dompet digital (e-wallet) dalam satu dasbor terpadu.
- **Catat Bersama (Shared Book)**: Kolaborasi pencatatan anggaran bersama pasangan, keluarga, atau tim kerja dengan sistem transfer saldo dan persetujuan iuran/permintaan dana.
- **AI Financial Assistant**: Konsultasi strategi hemat, ringkasan pengeluaran bulanan, dan pembacaan struk belanja otomatis.
- **Manajemen Hutang & Piutang**: Pengingat jatuh tempo pinjaman dan pelacakan pelunasan bertahap.
- **Bot Protection & Security**: Perlindungan pendaftaran dan login terhadap serangan bot/spam menggunakan Cloudflare Turnstile dengan rotasi kunci zero-downtime, serta Content Security Policy (CSP) berbasis cryptographic nonce.
- **Mobile Integration & In-App Auto Update**: Aplikasi mobile Android & iOS tersinkronisasi langsung dengan endpoint API web, dilengkapi fitur unduh pembaruan APK otomatis, notifikasi pengingat harian (07.30 & 19.30 waktu lokal), dan penanganan offline-first.

---

## 2. Tumpukan Teknologi (Technology Stack)

### Web Application (`mr`)
- **Bahasa & Framework**: PHP 8.4, Laravel 12
- **Basis Data**: PostgreSQL 16 (dengan ekstensi UUID & index teroptimasi)
- **Cache & Queue**: Redis 7 Alpine
- **Web Server**: Nginx 1.27 Alpine
- **Kontainerisasi**: Docker & Docker Compose
- **Frontend**: Blade Templating, Vanilla CSS (`app.css`, `shadcn.css`), Font Awesome 6, Chart.js

### Mobile Application (`mr-mobile`)
- **Framework**: Flutter SDK (Dart >= 3.2.0)
- **State & Storage**: SharedPreferences, ValueNotifiers, Local Cache Encryption
- **Notifikasi**: `flutter_local_notifications` & `timezone`
- **Ikonografi**: `lucide_icons_flutter`
- **Telemetri & Error Tracking**: Sentry Flutter SDK

---

## 3. Struktur Direktori Web (`mr`)

```text
d:\0Nafiurohman-Disk\bezn\mr/
├── app/
│   ├── Http/Controllers/       # Web & Admin Controllers
│   │   ├── Admin/              # Panel Kontrol Admin (Changelog, Mobile, Turnstile, dll)
│   │   └── Api/                # REST API Endpoint untuk Mobile
│   ├── Models/                 # Eloquent Data Models
│   ├── Services/               # Business Services (Turnstile, AI, Security, Audit)
│   └── Support/                # Helper utilities (Money, Seo, AssetUrl)
├── bootstrap/                  # Inisialisasi framework
├── config/                     # Konfigurasi Laravel & layanan pihak ketiga
├── database/
│   ├── migrations/             # Migrasi skema database PostgreSQL
│   └── seeders/                # Pengisi data awal database
├── docs/                       # Dokumentasi lengkap sistem (.md)
│   ├── README.md               # Ikhtisar sistem & panduan umum
│   ├── CHANGELOG_WEB.md        # Catatan rilis versi Web (v1.0.0 s.d v3.0.0+)
│   ├── CHANGELOG_MOBILE.md     # Catatan rilis versi Mobile (v1.0.0 s.d v1.5.6)
│   └── API_AND_SECURITY.md     # Panduan API, Keamanan Turnstile & CSP
├── docker/                     # Konfigurasi Dockerfile & Nginx
├── public/                     # Aset publik statis (CSS, JS, Logo, Downloads APK)
├── resources/
│   └── views/                  # Blade templates (User views, Admin views, Layouts)
├── routes/
│   ├── web.php                 # Rute web portal & admin panel
│   └── api.php                 # Rute API mobile
├── backup.sh                   # Skrip otomatis cadangan basis data
├── start.sh                    # Skrip inisialisasi lingkungan pertama kali
└── update.sh                   # Skrip pembaruan produksi (zero-downtime)
```

---

## 4. Panduan Pembaruan Produksi (Deployment)

Untuk memperbarui server produksi ke versi terbaru, cukup masuk ke terminal server dan jalankan:

```bash
git pull && ./update.sh
```

Skrip `./update.sh` secara otomatis menjalankan:
1. Pembuatan cadangan database PostgreSQL sebelum migrasi (`./backup.sh`).
2. Pemeriksaan dan eksekusi kontainer Docker (`docker compose up -d`).
3. Pembaruan dependensi PHP (`composer install --optimize-autoloader --no-interaction`).
4. Eksekusi berkas migrasi database baru (`php artisan migrate --force --no-interaction`).
5. Pembaruan symlink storage publik (`php artisan storage:link --force`).
6. Pembersihan cache rute, config, dan view (`php artisan optimize:clear`).
7. Penyegaran worker antrean dan restart Nginx/PHP-FPM.
8. Verifikasi pengujian HTTP respons 200/300.

