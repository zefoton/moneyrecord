<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_changelogs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('version', 50);
            $table->string('title', 255);
            $table->string('badge_label', 100)->nullable();
            $table->string('badge_class', 50)->default('badge-brand');
            $table->text('summary')->nullable();
            $table->json('items')->nullable();
            $table->date('release_date')->nullable();
            $table->boolean('is_published')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index('is_published');
            $table->index('display_order');
            $table->index('release_date');
        });

        // Seed riwayat versi rilis Mobile Money Record dari v1.0.0 hingga v1.5.6
        $entries = [
            [
                'version'       => 'v1.5.6',
                'title'         => 'Pembaruan Mandiri (In-App Auto Update), Pengingat Harian & Kolaborasi Catat Bersama',
                'badge_label'   => 'Rilis Terbaru (v1.5.6)',
                'badge_class'   => 'badge-brand',
                'summary'       => 'Versi 1.5.6 menghadirkan pembaruan besar dengan sistem in-app auto update langsung dari server web, notifikasi pengingat harian rutin pukul 07.30 & 19.30 waktu lokal perangkat, serta alur transfer dana dan verifikasi anggota dalam Catat Bersama.',
                'items'         => json_encode([
                    '🟢 Baru - In-App Auto Update: Aplikasi otomatis mendeteksi ketika admin mengunggah APK versi terbaru di web, lengkap dengan tanda panah pembaruan, peringatan ukuran file, dan progres bar download interaktif.',
                    '🟢 Baru - Pengingat Keuangan Rutin: Notifikasi otomatis setiap pukul 07.30 pagi dan 19.30 malam sesuai zona waktu perangkat untuk mengingatkan pencatatan transaksi harian.',
                    '🟢 Baru - Kontrol Notifikasi Mandiri: Sakelar on/off pengingat harian di halaman profil untuk fleksibilitas privasi pengguna.',
                    '🟢 Baru - Filter Anggota Buku Kas: Dropdown permintaan saldo di Catat Bersama hanya memuat anggota dalam buku kas terkait, mencegah salah kirim ke pengguna luar.',
                    '🟢 Baru - Alur Terima & Potong Aset: Anggota yang menerima permintaan dana dapat memilih aset pribadi miliknya sebelum saldo kas bersama bertambah.',
                    '🔵 Peningkatan - Deteksi Kondisi Offline: Pencegahan download pembaruan saat offline dan peringatan konektivitas internet.',
                ]),
                'release_date'  => '2026-11-04',
                'is_published'  => true,
                'display_order' => 1,
            ],
            [
                'version'       => 'v1.5.4',
                'title'         => 'Visualisasi Arus Kas & Sinkronisasi Offline Otomatis',
                'badge_label'   => 'Peningkatan',
                'badge_class'   => 'badge-neutral',
                'summary'       => 'Penyempurnaan grafik visualisasi keuangan bulanan serta mekanisme penyimpanan transaksi offline yang otomatis tersinkron saat internet pulih.',
                'items'         => json_encode([
                    '🟢 Baru - Grafik Arus Kas Visual: Tampilan area chart interaktif perbandingan pemasukan vs pengeluaran bulan berjalan di dasbor utama.',
                    '🔵 Peningkatan - Mode Sinkronisasi Offline: Transaksi yang dicatat tanpa koneksi internet otomatis diantrekan dan dikirim ke server saat online.',
                    '🔵 Peningkatan - Pengelompokan Kategori Transaksi dengan ikon tematik yang lebih ekspresif.',
                ]),
                'release_date'  => '2026-10-31',
                'is_published'  => true,
                'display_order' => 2,
            ],
            [
                'version'       => 'v1.5.0',
                'title'         => 'Integrasi Asisten Pintar AI & Desain Antarmuka Liquid Glass',
                'badge_label'   => 'Fitur Mayor',
                'badge_class'   => 'badge-brand',
                'summary'       => 'Hadirnya asisten cerdas berbasis AI di dalam aplikasi mobile untuk konsultasi anggaran keuangan dan analisis kebiasaan belanja, dipadukan dengan desain Liquid Glass adaptif.',
                'items'         => json_encode([
                    '🟢 Baru - Tanya AI Assistant: Konsultasi perencanaan anggaran, evaluasi pengeluaran bulanan, dan tips hemat langsung dari ponsel.',
                    '🟢 Baru - Desain UI Liquid Glass: Tampilan antarmuka modern dengan dukungan Tema Gelap (Dark Mode) dan Tema Terang (Light Mode) adaptif.',
                    '🟢 Baru - Manajemen Multi-Aset: Pengelompokan rekening bank, dompet digital (e-wallet), dan kas tunai.',
                ]),
                'release_date'  => '2026-10-27',
                'is_published'  => true,
                'display_order' => 3,
            ],
            [
                'version'       => 'v1.4.0',
                'title'         => 'Ruang Kolaborasi Catat Bersama & Pusat Notifikasi',
                'badge_label'   => 'Fitur Baru',
                'badge_class'   => 'badge-neutral',
                'summary'       => 'Pencatatan keuangan kolaboratif untuk pasangan, keluarga, atau tim kerja dalam satu buku kas bersama yang tersinkronisasi.',
                'items'         => json_encode([
                    '🟢 Baru - Buku Kas Catat Bersama: Buat ruang catatan bersama dan undang anggota melalui username atau email.',
                    '🟢 Baru - Pusat Notifikasi Real-time: Notifikasi lencana untuk undangan buku kas baru dan pengumuman resmi.',
                    '🔵 Peningkatan - Enkripsi API Token JWT & Pengamanan Session Handshake.',
                ]),
                'release_date'  => '2026-10-25',
                'is_published'  => true,
                'display_order' => 4,
            ],
            [
                'version'       => 'v1.3.0',
                'title'         => 'Manajemen Hutang Piutang & Filter Transaksi Fleksibel',
                'badge_label'   => 'Peningkatan',
                'badge_class'   => 'badge-neutral',
                'summary'       => 'Fitur pencatatan kewajiban hutang dan piutang agar tidak ada lagi catatan jatuh tempo yang terlewatkan.',
                'items'         => json_encode([
                    '🟢 Baru - Pencatatan Hutang & Piutang: Catat pinjaman ke pihak lain atau tagihan yang harus dibayar beserta tanggal jatuh tempo.',
                    '🔵 Peningkatan - Filter Riwayat Transaksi: Pencarian riwayat berdasarkan rentang tanggal, jenis aset, dan kategori pengeluaran/pemasukan.',
                ]),
                'release_date'  => '2026-10-20',
                'is_published'  => true,
                'display_order' => 5,
            ],
            [
                'version'       => 'v1.2.0',
                'title'         => 'Mode Privasi Saldo & Kategori Kustom',
                'badge_label'   => 'Peningkatan',
                'badge_class'   => 'badge-neutral',
                'summary'       => 'Fitur privasi untuk menyembunyikan nominal saldo di ruang publik dan kustomisasi kategori transaksi.',
                'items'         => json_encode([
                    '🟢 Baru - Sensor Saldo (Privacy Mode): Sembunyikan saldo rekening dengan ikon mata saat membuka aplikasi di tempat umum.',
                    '🟢 Baru - Kustomisasi Kategori: Tambah, ubah, dan hapus kategori transaksi sesuai kebutuhan finansial pribadi.',
                ]),
                'release_date'  => '2026-10-15',
                'is_published'  => true,
                'display_order' => 6,
            ],
            [
                'version'       => 'v1.1.0',
                'title'         => 'Penyimpanan Kredensial Terenkripsi & Stabilitas Jaringan',
                'badge_label'   => 'Optimasi',
                'badge_class'   => 'badge-neutral',
                'summary'       => 'Peningkatan keamanan penyimpanan lokal dan ketahanan konektivitas pada kondisi jaringan seluler yang fluktuatif.',
                'items'         => json_encode([
                    '🔵 Peningkatan - Penyimpanan Token Aman: Enkripsi kredensial pada penyimpanan lokal perangkat.',
                    '🔵 Peningkatan - Format Angka & Mata Uang: Standardisasi format Rupiah (IDR) di seluruh komponen formulir.',
                    '🟢 Perbaikan - Penanganan timeout koneksi HTTP pada jaringan sinyal lemah.',
                ]),
                'release_date'  => '2026-10-10',
                'is_published'  => true,
                'display_order' => 7,
            ],
            [
                'version'       => 'v1.0.0',
                'title'         => 'Peluncuran Perdana Money Record Mobile',
                'badge_label'   => 'Rilis Perdana',
                'badge_class'   => 'badge-brand',
                'summary'       => 'Peluncuran resmi perdana aplikasi Money Record Mobile untuk perangkat Android & iOS.',
                'items'         => json_encode([
                    '🟢 Baru - Peluncuran Resmi Money Record Mobile: Pencatatan keuangan harian praktis, cepat, dan ringan.',
                    '🟢 Baru - Dasbor Ringkasan Saldo: Pemantauan total saldo dan rekap pemasukan vs pengeluaran.',
                    '🟢 Baru - Catat Pemasukan & Pengeluaran Cepat: Formulir entri transaksi instan dengan pemilihan dompet/rekening.',
                    '🟢 Baru - Masuk & Registrasi Terintegrasi: Autentikasi aman terhubung langsung dengan akun web Money Record.',
                ]),
                'release_date'  => '2026-10-04',
                'is_published'  => true,
                'display_order' => 8,
            ],
        ];

        $now = now();
        foreach ($entries as $entry) {
            DB::table('mobile_changelogs')->insert([
                'id'            => (string) Str::uuid(),
                'version'       => $entry['version'],
                'title'         => $entry['title'],
                'badge_label'   => $entry['badge_label'],
                'badge_class'   => $entry['badge_class'],
                'summary'       => $entry['summary'],
                'items'         => $entry['items'],
                'release_date'  => $entry['release_date'],
                'is_published'  => $entry['is_published'],
                'display_order' => $entry['display_order'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_changelogs');
    }
};

