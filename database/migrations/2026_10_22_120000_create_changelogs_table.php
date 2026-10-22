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
        Schema::create('changelogs', function (Blueprint $table) {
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
        });

        // Seed initial release history
        $entries = [
            [
                'version'       => 'v3.0.0',
                'title'         => 'Era Baru Money Record: Lebih Cerdas, Kolaboratif & Modern',
                'badge_label'   => 'Rilis Mayor (Major Update)',
                'badge_class'   => 'badge-brand',
                'summary'       => 'Versi 3.0.0 adalah pembaruan terbesar sepanjang sejarah Money Record. Kami merombak total antarmuka aplikasi, meningkatkan arsitektur sistem ke teknologi generasi terbaru di domain moneyrecord.app, serta menghadirkan asisten pintar berbasis AI untuk mengotomatisasi pencatatan Anda.',
                'items'         => json_encode([
                    '🟢 Baru - AI Assistant & Scan Struk Otomatis: Malas mengetik transaksi satu per satu? Gunakan fitur AI Assistant untuk berkonsultasi soal keuangan Anda, atau cukup foto dan unggah struk belanja Anda - AI kami akan membaca dan mencatatnya secara otomatis.',
                    '🟢 Baru - Catat Bersama (Kolaborasi): Kelola keuangan bersama pasangan, keluarga, atau rekan bisnis dalam satu ruang pencatatan yang tersinkronisasi secara real-time.',
                    '🟢 Baru - Manajemen Hutang & Piutang: Catat dan pantau siapa yang meminjam uang Anda atau tagihan yang harus Anda bayar agar tidak ada lagi catatan yang terlupakan.',
                    '🟢 Baru - Keamanan Akun Ekstra (OTP & Pemulihan Kata Sandi): Penambahan sistem verifikasi kode OTP (One-Time Password) dan fitur Lupa Password mandiri yang lebih aman.',
                    '🟢 Baru - Kirim Masukan & Laporan Langsung: Menemukan kendala atau punya ide fitur? Kini Anda bisa mengirim laporan bug atau saran langsung ke tim Admin melalui formulir di dalam web.',
                    '🔵 Peningkatan - Redesign Penuh & Teknologi Generasi Baru: Tampilan antarmuka (UI/UX) yang sepenuhnya baru, lebih bersih, responsif di perangkat seluler, serta ditenagai infrastruktur modern yang jauh lebih cepat dan memiliki standar keamanan tingkat tinggi.',
                ]),
                'release_date'  => '2026-10-22',
                'is_published'  => true,
                'display_order' => 1,
            ],
            [
                'version'       => 'v2.4.0',
                'title'         => 'Penyesuaian Saldo & Aset',
                'badge_label'   => 'Fitur Baru',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🟢 Baru - Edit Nilai Saldo (Rekonsiliasi Aset): Kini Anda dapat mengubah dan menyesuaikan nilai saldo akhir secara langsung agar selaras dengan jumlah aset riil Anda di rekening maupun dompet tunai, tanpa merusak riwayat transaksi sebelumnya.',
                ]),
                'release_date'  => '2026-09-15',
                'is_published'  => true,
                'display_order' => 2,
            ],
            [
                'version'       => 'v2.3.0',
                'title'         => 'Pemeliharaan & Stabilisasi Sistem',
                'badge_label'   => 'Maintenance',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🟠 Perbaikan - Stabilisasi Performa: Perbaikan berbagai bug minor dan optimalisasi proses muat data (loading) pada halaman laporan bulanan agar tetap ringan digunakan.',
                ]),
                'release_date'  => '2026-08-20',
                'is_published'  => true,
                'display_order' => 3,
            ],
            [
                'version'       => 'v2.2.0',
                'title'         => 'Kontrol Anggaran & Target Keuangan',
                'badge_label'   => 'Fitur Baru',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🟢 Baru - Batas Pengeluaran (Budgeting): Tetapkan batas maksimal pengeluaran bulanan untuk mencegah pemborosan dan menjaga arus kas tetap sehat.',
                    '🟢 Baru - Target Pemasukan: Buat target capaian pemasukan atau tabungan dan pantau persentase progresnya langsung dari dashboard.',
                ]),
                'release_date'  => '2026-07-10',
                'is_published'  => true,
                'display_order' => 4,
            ],
            [
                'version'       => 'v2.1.0',
                'title'         => 'Pembaruan Keamanan',
                'badge_label'   => 'Keamanan',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🔵 Peningkatan - Lapisan Keamanan Data: Peningkatan sistem proteksi akses pengguna dan enkripsi komunikasi data untuk memastikan privasi catatan keuangan Anda tetap terlindungi.',
                ]),
                'release_date'  => '2026-06-05',
                'is_published'  => true,
                'display_order' => 5,
            ],
            [
                'version'       => '⚡ v2.0.0',
                'title'         => 'Modernisasi Sistem & Fondasi Baru',
                'badge_label'   => 'Rilis Mayor (Major Update)',
                'badge_class'   => 'badge-brand',
                'summary'       => null,
                'items'         => json_encode([
                    '🔵 Peningkatan - Migrasi ke Teknologi Modern: Perombakan fondasi sistem dari kode generasi pertama ke framework web modern. Pembaruan ini membuat aplikasi jauh lebih cepat, terstruktur, dan siap menampung fitur-fitur analitik yang lebih kompleks.',
                    '🔵 Peningkatan - Penyegaran Tampilan: Tata letak menu dan tabel transaksi yang lebih rapi untuk memudahkan navigasi harian.',
                ]),
                'release_date'  => '2026-05-01',
                'is_published'  => true,
                'display_order' => 6,
            ],
            [
                'version'       => 'v1.4.0',
                'title'         => 'Stabilisasi Aplikasi',
                'badge_label'   => 'Maintenance',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🟠 Perbaikan - Peningkatan Kestabilan: Penyempurnaan akurasi kalkulasi saldo otomatis dan perbaikan kendala teknis pada sesi masuk (login) pengguna.',
                ]),
                'release_date'  => '2026-04-12',
                'is_published'  => true,
                'display_order' => 7,
            ],
            [
                'version'       => 'v1.3.0',
                'title'         => 'Penguatan Keamanan Dasar',
                'badge_label'   => 'Keamanan',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🔵 Peningkatan - Keamanan Sistem: Penambahan filter validasi input dan perlindungan ekstra terhadap potensi celah keamanan pada formulir pencatatan.',
                ]),
                'release_date'  => '2026-03-01',
                'is_published'  => true,
                'display_order' => 8,
            ],
            [
                'version'       => 'v1.1.0',
                'title'         => 'Pencatatan Sekaligus (Bulk Input)',
                'badge_label'   => 'Fitur Baru',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🟢 Baru - Fitur Catat Banyak Sekaligus: Hemat waktu dengan memasukkan beberapa transaksi pemasukan atau pengeluaran sekaligus dalam satu kali simpan, tanpa perlu memuat ulang halaman berulang kali.',
                ]),
                'release_date'  => '2026-02-10',
                'is_published'  => true,
                'display_order' => 9,
            ],
            [
                'version'       => '🌱 v1.0.0',
                'title'         => 'Peluncuran Perdana (Initial Release)',
                'badge_label'   => 'Peluncuran Perdana',
                'badge_class'   => 'badge-neutral',
                'summary'       => null,
                'items'         => json_encode([
                    '🟢 Rilis Awal Money Record: Peluncuran versi pertama Money Record yang dibangun menggunakan PHP Native. Hadir dengan misi sederhana: menyediakan platform pencatatan pemasukan dan pengeluaran harian yang ringan, gratis, dan mudah diakses dari mana saja.',
                ]),
                'release_date'  => '2026-01-01',
                'is_published'  => true,
                'display_order' => 10,
            ],
        ];

        foreach ($entries as $e) {
            DB::table('changelogs')->insert(array_merge($e, [
                'id'         => (string) Str::uuid(),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('changelogs');
    }
};
