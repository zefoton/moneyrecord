# Dokumentasi API & Arsitektur Keamanan Money Record

Dokumen ini menjelaskan endpoint REST API yang digunakan oleh aplikasi mobile, mekanisme autentikasi, serta arsitektur keamanan tingkat enterprise yang diterapkan di Money Record.

---

## 1. Endpoint REST API Mobile

### Handshake & Discovery
* **`GET /api/mobile`**
  - Endpoint discovery utama yang dipanggil saat aplikasi mobile menginisialisasi jaringan.
  - Mengembalikan metadata konfigurasi server, active API path, dan rilis APK terbaru:
    ```json
    {
      "success": true,
      "data": {
        "status": "ok",
        "api_version": "v1",
        "base_url": "https://moneyrecord.app/api/mobile/v1",
        "latest_app_version": "1.5.6",
        "apk_download_url": "https://moneyrecord.app/download/apk",
        "apk_size": "24.5 MB",
        "force_update": false,
        "update_message": "Tersedia pembaruan aplikasi."
      }
    }
    ```

* **`GET /api/mobile/v1/status`**
  - Pemeriksaan status server, kesehatan API, dan pembaruan aplikasi secara berkala.

### Autentikasi Pengguna
* **`POST /api/mobile/v1/auth/login`**: Masuk akun via username/email dan kata sandi (mengembalikan JWT token 30 hari).
* **`POST /api/mobile/v1/auth/register`**: Pendaftaran akun pengguna baru.
* **`POST /api/mobile/v1/auth/web-session`**: Meminta URL sesi web sementara (`/mrmobsess_{token}/{path}`) untuk transisi mulus dari aplikasi ke portal web tanpa login ulang.

### Data Keuangan & Transaksi
* **`GET /api/mobile/v1/dashboard`**: Ringkasan saldo, statistik kas bulanan, dan daftar dompet aktif.
* **`GET /api/mobile/v1/transactions`**: Riwayat transaksi dengan parameter filter tanggal, limit, dan pagination.
* **`POST /api/mobile/v1/transactions`**: Menyimpan transaksi baru (pengeluaran atau pemasukan).
* **`GET /api/mobile/v1/assets`**: Daftar dompet, rekening bank, dan saldo masing-masing.

### Catat Bersama (Shared Book)
* **`GET /api/mobile/v1/shared-books`**: Daftar buku kas bersama yang diikuti oleh pengguna.
* **`GET /api/mobile/v1/shared-books/{id}`**: Rincian transaksi dan anggota buku kas.
* **`POST /api/mobile/v1/shared-books/{id}/transactions`**: Menyimpan transaksi pada buku kas bersama.
* **`POST /api/mobile/v1/shared-books/{id}/fund-requests/{reqId}/accept`**: Mengonfirmasi permintaan dana bersama dan memilih aset pribadi yang akan dipotong.

---

## 2. Arsitektur Keamanan Sistem

### A. Cloudflare Turnstile Bot Protection
* **Tujuan**: Mencegah serangan credential stuffing, brute force, dan spam pendaftaran akun baru secara otomatis oleh bot tanpa mengganggu kenyamanan pengguna manusia.
* **Mode Operasi**:
  1. **Mode Develop**: Menggunakan kunci uji dummy resmi Cloudflare (`1x00000000000000000000AA`), sehingga lingkungan lokal maupun staging tetap berjalan lancar tanpa memerlukan domain publik aktif.
  2. **Mode Production**: Memverifikasi token respons Turnstile langsung ke endpoint Cloudflare Siteverify (`https://challenges.cloudflare.com/turnstile/v0/siteverify`).
* **Zero-Downtime Key Rotation**:
  - Mendukung `Secret Key` dan `Previous Secret Key`.
  - Saat admin mengganti Secret Key di Cloudflare dashboard, token yang sedang berjalan di sesi pengguna diverifikasi secara fallback ke `Previous Secret Key` sehingga tidak terjadi penolakan mendadak.

### B. Content Security Policy (CSP) Berbasis Cryptographic Nonce
* **Tujuan**: Memitigasi serangan Cross-Site Scripting (XSS) dan injeksi kode berbahaya.
* **Implementasi**:
  - Middleware `SecurityHeaders.php` membangkitkan nonce acak 128-bit (`base64_encode(random_bytes(16))`) pada setiap request HTTP.
  - Setiap tag `<script>` pada halaman Blade wajib menyertakan atribut `nonce="{{ request()->attributes->get('csp_nonce') }}"`.
  - Seluruh script inline tanpa nonce otomatis diblokir oleh peramban pengguna.

### C. Audit Logging & Security Logging
* Setiap aksi administratif (perubahan pengaturan Turnstile, penambahan changelog, rilis APK baru) dicatat secara otomatis ke tabel `admin_audit_logs` dan `security_logs` lengkap dengan User ID, IP Address, User Agent, dan ringkasan diff perubahan.

