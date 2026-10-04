<?php

namespace App\Support;

/**
 * Documentation content for /help.
 *
 * Kept as plain PHP arrays so the wording can be edited without touching any
 * Blade file. To add a page: append an entry with a unique slug; it appears in
 * the sidebar and gets its own route automatically.
 */
final class HelpArticles
{
    /**
     * @return list<array{slug: string, title: string, group: string, icon: string, summary: string, sections: list<array{heading: string, body: list<string>}>}>
     */
    public static function all(): array
    {
        return array_map(self::decorate(...), self::articles());
    }

    /**
     * @return array{slug: string, title: string, group: string, icon: string, summary: string, sections: list<array{heading: string, body: list<string>}>}|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::articles() as $article) {
            if ($article['slug'] === $slug) {
                return self::decorate($article);
            }
        }

        return null;
    }

    /**
     * Up to three other pages from the same group.
     *
     * @return list<array{slug: string, title: string, summary: string}>
     */
    public static function related(string $slug): array
    {
        $current = self::find($slug);

        if ($current === null) {
            return [];
        }

        return collect(self::articles())
            ->filter(fn ($a) => $a['slug'] !== $slug && $a['group'] === $current['group'])
            ->take(3)
            ->map(fn ($a) => [
                'slug'    => $a['slug'],
                'title'   => $a['title'],
                'summary' => $a['summary'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function groups(): array
    {
        return collect(self::articles())->pluck('group')->unique()->values()->all();
    }

    // ------------------------------------------------------------------ content

    private static function articles(): array
    {
        return [
            [
                'slug' => 'memulai', 'group' => 'Mulai', 'icon' => 'fa-solid fa-rocket',
                'title' => 'Memulai dari Nol',
                'summary' => 'Buat akun, atur aset pertama, dan catat transaksi pertama dalam 5 menit.',
                'sections' => [
                    ['heading' => 'Langkah 1 — Buat akun', 'body' => [
                        'Buka halaman utama lalu klik "Daftar Gratis".',
                        'Isi nama lengkap, username, email, dan password (minimal 8 karakter).',
                        'Centang persetujuan Syarat & Ketentuan dan Kebijakan Privasi.',
                        'Verifikasi keamanan mungkin muncul — ini untuk Peanut protection dari bot.',
                    ]],
                    ['heading' => 'Langkah 2 — Cek aset awalmu', 'body' => [
                        'Saat pendaftaran selesai, kami membuat satu aset bernama "Cash" dengan saldo Rp 0.',
                        'Buka menu Aset untuk menambah rekening, dompet digital, atau investasi.',
                        'Masukkan saldo awal sesuai kondisi nyata saat ini.',
                        'Saldo awal ini penting: semua angka lain dihitung dari titik ini.',
                    ]],
                    ['heading' => 'Langkah 3 — Pilih "Uangmu"', 'body' => [
                        'Di Dashboard, klik tombol "Pilih Aset".',
                        'Centang aset yang benar-benar milikmu, lalu klik Simpan Pilihan.',
                        'Semua angka di Dashboard, Riwayat, dan Analisis akan mengikuti pilihan ini.',
                        'Kalau tidak memilih apa pun, semua aset tetap ikut dihitung.',
                    ]],
                    ['heading' => 'Langkah 4 — Catat transaksi', 'body' => [
                        'Klik tombol "Transaksi" di kanan atas.',
                        'Pilih jenis: Pemasukan, Pengeluaran, atau Transfer.',
                        'Isi tanggal, nominal, dan aset yang dipakai.',
                        'Butuh mencatat banyak sekaligus? Pakai mode beberapa baris di halaman yang sama.',
                    ]],
                ],
            ],
            [
                'slug' => 'aset', 'group' => 'Mulai', 'icon' => 'fa-solid fa-wallet',
                'title' => 'Mengelola Aset',
                'summary' => 'Tambah rekening, ganti nama, ubah urutan, dan samakan saldo dengan buku catatanmu.',
                'sections' => [
                    ['heading' => 'Jenis aset', 'body' => [
                        'Tunai — uang tunai di tangan.',
                        'Bank — rekening bank-tabungan atau giro.',
                        'Investasi — emas, saham, reksa dana, kripto, dan sejenisnya.',
                        'Lainnya — apa pun yang tidak masuk kategori di atas.',
                    ]],
                    ['heading' => 'Mengubah saldo', 'body' => [
                        'Saldo aset berubah OTOMATIS setiap kali kamu mencatat transaksi.',
                        'Kalau saldo di aplikasi tidak cocok dengan buku catatanmu, kamu bisa menimpanya manual.',
                        'Klik aset → Edit → isi saldo yang benar → Simpan.',
                        'HATI-HATI: menimpa saldo menghapus efek transaksi lama. Gunakan hanya untuk koreksi.',
                    ]],
                    ['heading' => 'Menghapus aset', 'body' => [
                        'Aset hanya bisa dihapus kalau saldonya sudah Rp 0.',
                        'Kalau masih ada saldo, pindahkan atau hapus transaksinya dulu.',
                        'Menghapus aset tidak menghapus transaksinya — hanya transaksi itu yang kehilangan rujukan aset.',
                    ]],
                    ['heading' => 'Mengubah urutan', 'body' => [
                        'Di halaman Aset, seret kartu ke posisi baru.',
                        'Urutan ini berlaku di Dashboard, Analisis, dan dropdown form transaksi.',
                    ]],
                ],
            ],
            [
                'slug' => 'transaksi', 'group' => 'Mulai', 'icon' => 'fa-solid fa-arrow-right-arrow-left',
                'title' => 'Memasukkan Transaksi',
                'summary' => 'Pemasukan, pengeluaran, transfer, dan mode catat banyak sekaligus.',
                'sections' => [
                    ['heading' => 'Tiga jenis transaksi', 'body' => [
                        'Pemasukan — uang masuk ke aset. Saldo aset bertambah.',
                        'Pengeluaran — uang keluar dari aset. Saldo aset berkurang.',
                        'Transfer — uang pindah dari satu aset ke aset lain. Saldo asal berkurang, saldo tujuan berkurang.',
                    ]],
                    ['heading' => 'Transfer antar aset', 'body' => [
                        'Transfer dipakai saat uang benar-benar berpindah tempat:',
                        'Contoh: tarik tunai dari BCA ke dompet Cash.',
                        'Aset tujuan WAJIB berbeda dari aset asal.',
                        'Kategori tidak dipakai pada transfer.',
                    ]],
                    ['heading' => 'Mode beberapa baris', 'body' => [
                        'Butuh catat 10 pengeluaran sekaligus? Buka "Tambah Transaksi" lalu pakai mode beberapa baris.',
                        'Klik "Tambah baris" untuk menambah baris, atau "Salin baris" untuk meniru baris di atasnya.',
                        'Semua baris disimpan sekaligus — kalau satu baris salah, semuanya dibatalkan supaya tidak ada data setengah jadi.',
                    ]],
                    ['heading' => 'Mengedit dan menghapus', 'body' => [
                        'Mengedit transaksi otomatis membalik efek lamanya pada saldo, lalu menerapkan yang baru.',
                        'Jadi saldo tetap akurat walaupun nominal, aset, atau jenisnya berubah.',
                        'Menghapus transaksi juga membalik efeknya.',
                    ]],
                ],
            ],
            [
                'slug' => 'hutang-piutang', 'group' => 'Fitur', 'icon' => 'fa-solid fa-handshake',
                'title' => 'Hutang & Piutang',
                'summary' => 'Catat uang yang dipinjam dan yang dipinjamkan, lengkap dengan cicilan dan pengingat.',
                'sections' => [
                    ['heading' => 'Dua jenis', 'body' => [
                        'Piutang — orang lain utang ke kamu. Uang itu dianggap sudah keluar dari asetmu.',
                        'Hutang — kamu utang ke orang lain. Uang itu dianggap sudah masuk ke asetmu.',
                    ]],
                    ['heading' => 'Cara kerjanya terhadap saldo aset', 'body' => [
                        'Buat PIUTANG → saldo aset yang dipilih BERKURANG sebesar nominalnya.',
                        'Buat HUTANG → saldo aset yang dipilih BERTAMBAH sebesar nominalnya.',
                        'Dicatat sebagai pembayaran → saldo aset BERTAMBAH sebesar yang dibayar (untuk piutang).',
                        'Semua perubahan ini otomatis dan bisa dibatalkan kapan saja.',
                    ]],
                    ['heading' => 'Pilih asetnya dengan benar', 'body' => [
                        'Setiap utang piutang harus punya satu aset.',
                        'Untuk piutang, pilih aset tempat uang itu tadinya berada.',
                        'Untuk hutang, pilih aset tempat uang itu diterima.',
                        'Pembayaran otomatis masuk ke aset yang sama — ganti asetnya lewat Edit kalau perlu.',
                    ]],
                    ['heading' => 'Bayar sebagian (cicilan)', 'body' => [
                        'Di halaman detail utang piutang, klik "Catat Pembayaran".',
                        'Masukkan nominal pembayaran dan tanggalnya.',
                        'Status otomatis berubah jadi "Sebagian" lalu "Lunas" ketika sudah penuh.',
                        'Nominal pembayaran tidak boleh melebihi sisa yang harus dibayar.',
                        'Nominal utama tidak bisa dikecilkan di bawah total yang sudah dibayar.',
                    ]],
                    ['heading' => 'Jatuh tempo & pengingat', 'body' => [
                        'Isi tanggal jatuh tempo supaya kamu dapat pengingat.',
                        'Aktifkan notifikasi Telegram di menu Pengaturan → Telegram.',
                        'Money Record mengirim pengingat sebelum dan sesudah tanggal jatuh tempo.',
                    ]],
                ],
            ],
            [
                'slug' => 'anggaran', 'group' => 'Fitur', 'icon' => 'fa-solid fa-bullseye',
                'title' => 'Budget & Target',
                'summary' => 'Batasi pengeluaran dan tetapkan target pemasukan bulanan.',
                'sections' => [
                    ['heading' => 'Menyalakan batasan', 'body' => [
                        'Buka Pengaturan, aktifkan sakelar "Batasan Pengeluaran".',
                        'Isi nominal batasnya, lalu Simpan.',
                        'Dashboard menampilkan bar progres lengkap dengan persentase terpakai.',
                    ]],
                    ['heading' => 'Arti warna progres', 'body' => [
                        'Hijau — masih aman, di bawah 50% terpakai.',
                        'Kuning — sudah hati-hati, 50% sampai 85% terpakai.',
                        'Merah dan berdenyut — sudah lebih dari 85%, kurangi pengeluaran.',
                    ]],
                    ['heading' => 'Target pemasukan', 'body' => [
                        'Cara kerjanya sama persis dengan batasan pengeluaran, tapi untuk pemasukan.',
                        'Berguna untuk mengukur apakah target gaji atau usaha kamu tercapai.',
                    ]],
                ],
            ],
            [
                'slug' => 'asisten-ai', 'group' => 'Fitur', 'icon' => 'fa-solid fa-sparkles',
                'title' => 'Asisten AI',
                'summary' => 'Tanya apa saja tentang keuanganmu dengan model AI pilihanmu sendiri.',
                'sections' => [
                    ['heading' => 'Cara mengaktifkan', 'body' => [
                        'Buka Pengaturan → AI, lalu nyalakan sakelar utama.',
                        'Pilih provider: OpenAI, Anthropic, Google Gemini, OpenRouter, Ollama (lokal), atau Custom.',
                        'Tempel API key milikmu sendiri. Money Record tidak menyediakan key.',
                        'Klik "Muat Daftar Model" untuk melihat model yang kompatibel dengan key itu.',
                        'Pilih satu model, lalu klik "Tes Koneksi".',
                    ]],
                    ['heading' => 'Kenapa pakai API key sendiri?', 'body' => [
                        'Money Record tidak menyimpan atau memakai uangmu untuk AI.',
                        'Biaya pemakaian AI sepenuhnya ditanggung oleh provider yang kamu pilih.',
                        'API key disimpan terenkripsi di database dan tidak pernah ditampilkan utuh.',
                    ]],
                    ['heading' => 'Apa saja yang dikirim ke AI?', 'body' => [
                        'Hanya ringkasan agregat: total saldo, pemasukan/pengeluaran per bulan, dan kategori terbesar.',
                        'Detail transaksi per transaksi, nomor rekening, dan data pribadi TIDAK dikirim.',
                    ]],
                    ['heading' => 'Kalau ada error', 'body' => [
                        '"API key belum diisi" — masukkan key di Pengaturan → AI.',
                        '"API key tidak valid" — periksa kembali key-nya, jangan ada spasi tambahan.',
                        '"API key sudah kedaluwarsa" — buat key baru di dashboard provider, lalu perbarui di sini.',
                        '"Batas penggunaan tercapai" — tunggu sekitar satu menit, atau naikkan paketmu.',
                        '"Tidak bisa menghubungi provider" — cek koneksi internet, atau pastikan Ollama menyala kalau memakai model lokal.',
                        '"Model tidak ditemukan" — muat ulang daftar model lalu pilih yang tersedia.',
                    ]],
                    ['heading' => 'Memindai struk', 'body' => [
                        'Tombol pindai struk hanya muncul kalau asisten AI aktif.',
                        'Upload foto struk atau screenshot rekening.',
                        'AI membaca tanggal, nominal, merchant, dan kategori, lalu menampilkan pratinjau.',
                        'Centang transaksi yang mau disimpan, bisa diedit dulu, baru disimpan.',
                    ]],
                ],
            ],
            [
                'slug' => 'telegram', 'group' => 'Fitur', 'icon' => 'fa-solid fa-paper-plane',
                'title' => 'Notifikasi Telegram',
                'summary' => 'Terima pengingat jatuh tempo dan peringatan anggaran lewat bot Telegram.',
                'sections' => [
                    ['heading' => 'Cara membuat bot', 'body' => [
                        'Buka Telegram, cari @BotFather, lalu kirim perintah /newbot.',
                        'Ikuti langkahnya sampai kamu dapat token berbentuk 123456789:ABCdef...',
                        'Salin token itu — itulah "Bot Token" di pengaturan.',
                    ]],
                    ['heading' => 'Cara mendapatkan Chat ID', 'body' => [
                        'Buka chat baru dengan bot kamu, lalu kirim pesan apa saja (misalnya "halo").',
                        'Buka browser ke https://api.telegram.org/bot<TOKEN>/getUpdates',
                        'Salin angka pada bagian "chat" → itu Chat ID kamu.',
                    ]],
                    ['heading' => 'Mengaktifkan notifikasi', 'body' => [
                        'Tempel token dan Chat ID, lalu pilih notifikasi mana yang mau dinyalakan.',
                        'Klik "Kirim Pesan Tes" untuk memastikan semua sudah benar.',
                        'Kalau tes berhasil, bot akan mengirim pesan konfirmasi ke chat kamu.',
                    ]],
                    ['heading' => 'Kalau tes gagal', 'body' => [
                        '"Bot token tidak valid" — salin ulang token dari BotFather tanpa spasi tambahan.',
                        '"Chat ID tidak ditemukan" — kirim satu pesan dulu ke bot, lalu ambil Chat ID ulang.',
                    ]],
                ],
            ],
            [
                'slug' => 'riwayat', 'group' => 'Fitur', 'icon' => 'fa-solid fa-clock-rotate-left',
                'title' => 'Riwayat & Ekspor',
                'summary' => 'Saring transaksi berdasarkan periode, aset, dan kategori, lalu ekspor ke CSV atau PDF.',
                'sections' => [
                    ['heading' => 'Filter periode', 'body' => [
                        '7 Hari — tujuh hari terakhir, bukan kalender Senin–Minggu.',
                        'Bulan Ini — dari tanggal 1 sampai hari ini.',
                        'Kustom — tentukan tanggal sendiri.',
                    ]],
                    ['heading' => 'Filter aset', 'body' => [
                        'Memilih aset akan menampilkan transaksi yang memakai aset itu.',
                        'Transfer ikut muncul baik di aset asal maupun aset tujuan.',
                    ]],
                    ['heading' => 'Ekspor', 'body' => [
                        'CSV — untuk dibuka di Excel atau Google Sheets.',
                        'PDF — laporan rapi dengan ringkasan dan rincian per kategori.',
                        'Keduanya mengikuti filter yang sedang aktif.',
                    ]],
                ],
            ],
            [
                'slug' => 'pwa', 'group' => 'Aplikasi', 'icon' => 'fa-solid fa-mobile-screen',
                'title' => 'Memasang sebagai Aplikasi',
                'summary' => 'Pasang di Android dan iPhone supaya jalan seperti aplikasi biasa.',
                'sections' => [
                    ['heading' => 'Android (Chrome)', 'body' => [
                        'Buka aplikasi di browser Chrome.',
                        'Klik menu tiga titik → "Add to Home screen" atau "Install app".',
                        'Konfirmasi, lalu aplikasi muncul di layar utama dengan ikon sendiri.',
                    ]],
                    ['heading' => 'iPhone / iPad (Safari)', 'body' => [
                        'Safari adalah satu-satunya browser yang bisa memasang PWA di iOS.',
                        'Buka aplikasi, lalu ketuk tombol Bagikan ( kotak dengan panah ke atas).',
                        'Pilih "Add to Home Screen" → Tambah.',
                        'Aplikasi berjalan layar penuh tanpa address bar.',
                    ]],
                    ['heading' => 'Mode offline', 'body' => [
                        'Halaman yang pernah kamu buka tetap bisa dibuka tanpa internet.',
                        'Menulis transaksi baru tetap butuh koneksi.',
                    ]],
                ],
            ],
            [
                'slug' => 'keamanan', 'group' => 'Aplikasi', 'icon' => 'fa-solid fa-shield-halved',
                'title' => 'Keamanan & Data Pribadimu',
                'summary' => 'Bagaimana Money Record melindungi data dan apa yang bisa kamu lakukan sendiri.',
                'sections' => [
                    ['heading' => 'PerlindunganAkun', 'body' => [
                        'Password disimpan dengan bcrypt — tidak pernah dibaca siapa pun, termasuk kami.',
                        'Sesi diacak ulang setiap kali kamu login, sehingga tidak bisa dibajak.',
                        'Ada verifikasi keamanan (Cloudflare Turnstile) untuk menahan bot.',
                        'Percobaan login dibatasi supaya tidak bisa ditebak berulang-ulang.',
                    ]],
                    ['heading' => 'API key dan token bot', 'body' => [
                        'API key AI dan bot token Telegram disimpan terenkripsi.',
                        'Di halaman pengaturan, key ditampilkan tersamar seperti sk-a•••9f2a.',
                        'Kalau lupa encryption key, isi ulang saja — key lama tidak bisa dipulihkan.',
                    ]],
                    ['heading' => 'Data kamu', 'body' => [
                        'Semua data disimpan di server kami dalam database terpisah per pengguna.',
                        'Kamu hanya bisa melihat dan mengubah data milikmu sendiri.',
                        'Tidak ada iklan, tidak ada penjualan data ke pihak ketiga.',
                    ]],
                    ['heading' => 'Saran keamananmu', 'body' => [
                        'Pakai password yang panjang dan berbeda dari email-mu.',
                        'Jangan bagikan API key ke siapa pun, termasuk ke kami.',
                        'Kalau memakai perangkat bersama, selalu keluar setelah selesai.',
                    ]],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $article
     * @return array{slug: string, title: string, group: string, icon: string, summary: string, sections: list<array{heading: string, body: list<string>}>}
     */
    private static function decorate(array $article): array
    {
        return [
            'slug'    => $article['slug'],
            'title'   => $article['title'],
            'group'   => $article['group'],
            'icon'    => $article['icon'],
            'summary' => $article['summary'],
            'sections' => $article['sections'],
        ];
    }
}
