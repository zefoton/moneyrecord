# Money Record

Aplikasi pencatat keuangan pribadi (Open Source by Zefoton Technologies) - Laravel 12, Blade, PostgreSQL 16, Redis, Docker.

## Menjalankan

```bash
./start.sh      # build + jalankan semua container (port 9797)
./status.sh     # status container + cek HTTP
./restart.sh    # restart + bersihkan cache (untuk development)
./stop.sh       # matikan semua container
./test.sh       # jalankan test suite (SQLite in-memory, aman)
./optimise.sh   # cache config/route/view untuk produksi
```

Buka <http://127.0.0.1:9797>.

## Akun

Tidak ada password yang tersimpan di dokumen ini.

Pemilik (superadmin) dibuat lewat perintah berikut — jalankan sekali, lalu
simpan password-nya di password manager:

```bash
# Dengan Docker:
./start.sh
docker compose exec -T php php artisan moneyrecord:make-superadmin \
    email@domain.com --name="Nama Kamu" --password='PASSWORD-KUAT'

# Tanpa Docker (langsung di root proyek):
php artisan moneyrecord:make-superadmin \
    email@domain.com --name="Nama Kamu" --password='PASSWORD-KUAT'
```

Akun demo bisa dibuat dengan perintah yang sama; peran `superadmin` hanya bisa
diberikan lewat `moneyrecord:make-superadmin`.

55 akun lama hasil migrasi memakai password lamanya masing-masing.

### Jangan pernah menjalankan PHPUnit langsung

```bash
./test.sh          # ✅ satu-satunya cara aman
```

`RefreshDatabase` menjalankan `migrate:fresh`. Kalau suite dijalankan di luar
`./test.sh`, Laravel bisa resolve koneksi MySQL sungguhan dan **menghapus
seluruh isi database**. `tests/TestCase.php` sekarang menolak jalan sebelum
`migrate:fresh` dieksekusi, tapi `./test.sh` tetap satu-satunya cara yang
dijamin aman.

### Role

`user` < `admin` < `superadmin`

- **user** — aplikasi biasa.
- **admin** — bisa melihat ringkasan platform dan menulis artikel bantuan.
- **superadmin** — satu-satunya yang bisa mengubah peran, menonaktifkan, dan
  menghapus pengguna. Akun pemilik **tidak bisa** dihapus, dinonaktifkan, atau
  diturunkan — bahkan oleh superadmin lain.

Promotion ke superadmin hanya lewat perintah:

```bash
docker compose exec php php artisan moneyrecord:make-superadmin email@contoh.id --password='rahasia123'
```

### Ketentuan Format Username

Username akun memiliki aturan validasi ketat demi konsistensi dan keamanan:
- **Panjang:** 3 hingga 50 karakter.
- **Karakter yang Diizinkan:**
  - Huruf kecil (`a-z`) — huruf besar/kapital **tidak diizinkan**.
  - Angka (`0-9`).
  - Simbol titik (`.`), garis bawah (`_`), dan tanda strip/minus (`-`).
- **Karakter yang Dilarang:**
  - **Spasi** tidak diperbolehkan.
  - Karakter spesial lainnya (seperti `@`, `#`, `$`, `%`, `!`, dsb.) dilarang.
- **Keunikan:** Username harus unik di seluruh sistem.

### Panel admin

| Halaman | Isi |
|---|---|
| `/admin` | KPI platform, tren 30 hari, pengguna teraktif, pengguna terbaru |
| `/admin/artikel` | Tulis/edit/terbitkan artikel documentation `/help` |
| `/admin/pengguna` | Cari, ubah peran, nonaktifkan, hapus pengguna |

## Arsitektur

```
app/
  Console/Commands/     ImportLegacyData, SendDebtReminders
  Http/Controllers/     Auth\, halaman, API JSON
  Http/Middleware/      SecurityHeaders (CSP), ThrottleAuth, RevokeStaleSessions
  Models/               User, Asset, Category, Transaction, Debt, DebtPayment,
                        Contact, BudgetSetting, AiSetting, AiChat,
                        ReceiptScan + enum (AiProvider, AssetType,
                        TransactionType)
  Services/             BalanceService, TransactionService, DebtService,
                        AiClient, ReceiptScanner, TurnstileService,
                        FinancialContext, MarkdownSanitizer, BaseUrlGuard
  Support/              Money, Tanggal, Statistik, AiStatus, HelpArticles
  View/Composers/       AiChatComposer (status AI untuk seluruh view)
```

## Aturan uang (penting)

Semua perubahan saldo melewati `BalanceService`:

- Uang dihitung sebagai **integer cents**, bukan float.
- `toCents()` selalu mengartikan input sebagai **unit penuh** (50000 = Rp 50.000).
- Tiap penulisan mengunci baris aset (`lockForUpdate`) di dalam DB transaction.
- Edit/hapus transaksi **membalik efek lama** dulu sebelum menerapkan yang baru.

### Piutang & Hutang

| Aksi | Saldo aset |
|---|---|
| Buat **piutang** (orang utang ke kamu) | **berkurang** |
| Buat **hutang** (kamu utang ke orang) | **bertambah** |
| Dicatat pembayaran | **bertambah** (piutang) / **berkurang** (hutang) |

## Perintah berguna

```bash
docker compose exec php php artisan moneyrecord:remind-debts
docker compose exec php php artisan moneyrecord:import-legacy --dry-run
docker compose exec php php artisan schedule:list
```

## Catatan keamanan

- Password di-hash **bcrypt**; sesi diacak ulang saat login.
- Rate limit login: 5×/15 menit per identitas **dan** per IP. Login yang
  **berhasil tidak pernah** menghabiskan kuota.
- CSP berbasis **nonce**; seluruh inline script diberi nonce.
- Output AI di-sanitize **saat ditulis dan saat dirender**.
- `base_url` AI divalidasi (anti-SSRF): HTTPS wajib untuk provider custom,
  link-local/metadata selalu ditolak.
- API key AI & bot token disimpan **terenkripsi** (AES-256-GCM).

## Data

Backup legacy ada di database `moneyrecord_legacy` (read-only).
Migrasi: `php artisan moneyrecord:import-legacy --replace`
Migrasi selalu memverifikasi saldo hasil import terhadap saldo legacy.
