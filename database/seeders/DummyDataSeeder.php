<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Asset;
use App\Models\BudgetSetting;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Debt;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure test users exist
        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'id' => (string) Str::uuid(),
                'nama_lengkap' => 'Administrator',
                'email' => 'admin@example.com',
                'password' => Hash::make('admin12345'),
                'role' => 'superadmin',
                'email_verified_at' => now(),
                'onboarding_completed_at' => now(),
            ]
        );

        $user = User::firstOrCreate(
            ['username' => 'testuser'],
            [
                'id' => (string) Str::uuid(),
                'nama_lengkap' => 'Nafiurrohman',
                'email' => 'test@example.com',
                'password' => Hash::make('password'),
                'role' => 'user',
                'email_verified_at' => now(),
                'onboarding_completed_at' => now(),
            ]
        );

        // Seed for both users (or primarily $user and $admin)
        foreach ([$user, $admin] as $u) {
            $this->seedUserData($u);
        }

        // Seed shared book between admin and testuser
        $this->seedSharedBookData($admin, $user);

        // Seed platform dummy data for Admin panel (articles, visits)
        $this->seedAdminData($admin);
    }

    private function seedUserData(User $user): void
    {
        // Budget settings
        BudgetSetting::updateOrCreate(
            ['user_id' => $user->id],
            [
                'expense_limit_enabled' => true,
                'expense_limit' => 8500000,
                'income_target_enabled' => true,
                'income_target' => 15000000,
            ]
        );

        // Categories
        $incomeCategories = [
            'Gaji Pokok' => 'fa-solid fa-money-bill-wave',
            'Bonus & THR' => 'fa-solid fa-gift',
            'Freelance & Proyek' => 'fa-solid fa-laptop-code',
            'Investasi & Dividen' => 'fa-solid fa-chart-line',
            'Hadiah & Cashback' => 'fa-solid fa-coins',
        ];

        $expenseCategories = [
            'Makanan & Minuman' => 'fa-solid fa-utensils',
            'Belanja Bulanan' => 'fa-solid fa-cart-shopping',
            'Transportasi & Bensin' => 'fa-solid fa-gas-pump',
            'Tagihan & Utilitas' => 'fa-solid fa-bolt',
            'Hiburan & Langganan' => 'fa-solid fa-film',
            'Kesehatan & Obat' => 'fa-solid fa-notes-medical',
            'Edukasi & Kursus' => 'fa-solid fa-book-open',
            'Donasi & Sedekah' => 'fa-solid fa-hand-holding-heart',
        ];

        $catModels = [];
        $order = 1;
        foreach ($incomeCategories as $name => $icon) {
            $catModels['income'][$name] = Category::firstOrCreate(
                ['user_id' => $user->id, 'name' => $name, 'type' => 'income'],
                ['id' => (string) Str::uuid(), 'display_order' => $order++]
            );
        }
        foreach ($expenseCategories as $name => $icon) {
            $catModels['expense'][$name] = Category::firstOrCreate(
                ['user_id' => $user->id, 'name' => $name, 'type' => 'expense'],
                ['id' => (string) Str::uuid(), 'display_order' => $order++]
            );
        }

        // Assets
        $assetsData = [
            ['name' => 'Rekening BCA', 'type' => 'bank', 'balance' => 14750000],
            ['name' => 'Mandiri Tabungan', 'type' => 'bank', 'balance' => 8200000],
            ['name' => 'Dompet Tunai', 'type' => 'cash', 'balance' => 1250000],
            ['name' => 'GoPay & E-Wallet', 'type' => 'other', 'balance' => 680000],
            ['name' => 'Bibit Reksa Dana', 'type' => 'investment', 'balance' => 12500000],
        ];

        $assetModels = [];
        foreach ($assetsData as $i => $a) {
            $assetModels[$a['name']] = Asset::firstOrCreate(
                ['user_id' => $user->id, 'name' => $a['name']],
                [
                    'id' => (string) Str::uuid(),
                    'type' => $a['type'],
                    'balance' => $a['balance'],
                    'display_order' => $i + 1,
                ]
            );
        }

        // Contacts
        $contactBudi = Contact::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Budi Santoso'],
            ['id' => (string) Str::uuid(), 'phone' => '081234567890', 'email' => 'budi@example.com']
        );
        $contactSiti = Contact::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Siti Nurhaliza'],
            ['id' => (string) Str::uuid(), 'phone' => '085678901234', 'email' => 'siti@example.com']
        );

        // Debts
        $bca = $assetModels['Rekening BCA'];
        Debt::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Pinjaman Budi Santoso'],
            [
                'id' => (string) Str::uuid(),
                'contact_id' => $contactBudi->id,
                'asset_id' => $bca->id,
                'type' => 'piutang',
                'amount' => 1500000,
                'paid_amount' => 500000,
                'date' => CarbonImmutable::create(2026, 10, 2)->toDateString(),
                'due_date' => CarbonImmutable::create(2026, 11, 2)->toDateString(),
                'status' => 'partial',
                'description' => 'Pinjaman untuk servis motor',
            ]
        );

        Debt::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Cicilan Gadget'],
            [
                'id' => (string) Str::uuid(),
                'contact_id' => $contactSiti->id,
                'asset_id' => $bca->id,
                'type' => 'hutang',
                'amount' => 4500000,
                'paid_amount' => 2250000,
                'date' => CarbonImmutable::create(2026, 9, 15)->toDateString(),
                'due_date' => CarbonImmutable::create(2026, 12, 15)->toDateString(),
                'status' => 'partial',
                'description' => 'Cicilan 3x monitor kerja',
            ]
        );

        // Transactions if user has few or none
        if (Transaction::where('user_id', $user->id)->count() > 10) {
            return;
        }

        $bcaId = $assetModels['Rekening BCA']->id;
        $mandiriId = $assetModels['Mandiri Tabungan']->id;
        $cashId = $assetModels['Dompet Tunai']->id;
        $gopayId = $assetModels['GoPay & E-Wallet']->id;

        // Current Month: October 2026 (Dates 1 to 13)
        $octTransactions = [
            // Date, Type, Category, Asset, Amount, Description
            [1, 'income', 'Gaji Pokok', $bcaId, 12500000, 'Gaji Bulanan Oktober 2026'],
            [1, 'expense', 'Tagihan & Utilitas', $bcaId, 450000, 'Tagihan Listrik PLN'],
            [2, 'expense', 'Belanja Bulanan', $bcaId, 850000, 'Belanja Supermarket Mingguan'],
            [2, 'expense', 'Makanan & Minuman', $cashId, 45000, 'Makan Siang Nasi Padang'],
            [3, 'expense', 'Tagihan & Utilitas', $mandiriId, 385000, 'Internet & Wi-Fi Rumah'],
            [4, 'expense', 'Transportasi & Bensin', $cashId, 150000, 'Isi Bensin Pertamax'],
            [5, 'income', 'Freelance & Proyek', $mandiriId, 2500000, 'Pembayaran Proyek Landing Page'],
            [5, 'expense', 'Hiburan & Langganan', $bcaId, 186000, 'Langganan Netflix & Spotify'],
            [6, 'expense', 'Makanan & Minuman', $gopayId, 68000, 'Kopi dan Roti Kerja'],
            [7, 'expense', 'Transportasi & Bensin', $gopayId, 45000, 'Ongkos Ojol'],
            [8, 'expense', 'Makanan & Minuman', $bcaId, 320000, 'Makan Malam Akhir Pekan'],
            [9, 'expense', 'Edukasi & Kursus', $bcaId, 250000, 'Buku Pemrograman Web'],
            [10, 'expense', 'Kesehatan & Obat', $cashId, 85000, 'Vitamin dan Obat Flu'],
            [10, 'income', 'Investasi & Dividen', $mandiriId, 450000, 'Dividen Reksa Dana Pasar Uang'],
            [11, 'expense', 'Belanja Bulanan', $bcaId, 420000, 'Belanja Sayur dan Buah'],
            [12, 'expense', 'Makanan & Minuman', $cashId, 55000, 'Makan Siang & Es Teh'],
            [12, 'expense', 'Transportasi & Bensin', $cashId, 50000, 'Bensin Motor'],
            [13, 'expense', 'Donasi & Sedekah', $gopayId, 100000, 'Sedekah Jumat Berkah'],
        ];

        foreach ($octTransactions as $trx) {
            Transaction::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => $trx[1],
                'category_id' => $catModels[$trx[1]][$trx[2]]->id ?? null,
                'asset_id' => $trx[3],
                'amount' => $trx[4],
                'date' => CarbonImmutable::create(2026, 10, $trx[0])->toDateString(),
                'description' => $trx[5],
                'created_at' => CarbonImmutable::create(2026, 10, $trx[0], 10, 0, 0),
            ]);
        }

        // September 2026 (Dates 1 to 30)
        $sepTransactions = [
            [1, 'income', 'Gaji Pokok', $bcaId, 12500000, 'Gaji Bulanan September 2026'],
            [2, 'expense', 'Tagihan & Utilitas', $bcaId, 420000, 'Tagihan Listrik September'],
            [3, 'expense', 'Belanja Bulanan', $bcaId, 920000, 'Belanja Dapur'],
            [5, 'expense', 'Transportasi & Bensin', $cashId, 150000, 'Bensin Mobil'],
            [8, 'expense', 'Makanan & Minuman', $cashId, 250000, 'Makan Bareng Keluarga'],
            [12, 'expense', 'Tagihan & Utilitas', $mandiriId, 385000, 'Internet Wi-Fi'],
            [15, 'income', 'Freelance & Proyek', $mandiriId, 1800000, 'Proyek Desain Grafis'],
            [18, 'expense', 'Hiburan & Langganan', $bcaId, 186000, 'Langganan Streaming'],
            [22, 'expense', 'Belanja Bulanan', $bcaId, 650000, 'Belanja Mingguan'],
            [26, 'expense', 'Kesehatan & Obat', $cashId, 120000, 'Cek Kesehatan'],
            [28, 'expense', 'Makanan & Minuman', $gopayId, 145000, 'Makan Siang Kantor'],
            [30, 'expense', 'Donasi & Sedekah', $gopayId, 100000, 'Donasi Panti Asuhan'],
        ];

        foreach ($sepTransactions as $trx) {
            Transaction::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => $trx[1],
                'category_id' => $catModels[$trx[1]][$trx[2]]->id ?? null,
                'asset_id' => $trx[3],
                'amount' => $trx[4],
                'date' => CarbonImmutable::create(2026, 9, $trx[0])->toDateString(),
                'description' => $trx[5],
                'created_at' => CarbonImmutable::create(2026, 9, $trx[0], 10, 0, 0),
            ]);
        }
    }

    private function seedAdminData(User $admin): void
    {
        // Articles
        Article::firstOrCreate(
            ['slug' => '5-tips-mengelola-keuangan-pribadi'],
            [
                'id' => (string) Str::uuid(),
                'author_id' => $admin->id,
                'title' => '5 Tips Mengelola Keuangan Pribadi yang Efektif',
                'group' => 'dasar',
                'icon' => 'fa-solid fa-lightbulb',
                'summary' => 'Panduan praktis menyusun anggaran, mencatat arus kas, dan mencapai kemerdekaan finansial.',
                'sections' => [
                    ['heading' => 'Pentingnya Pencatatan', 'body' => ['Mencatat setiap pengeluaran membantu Anda melihat kebocoran keuangan.']],
                    ['heading' => 'Metode 50/30/20', 'body' => ['Alokasikan 50% untuk kebutuhan, 30% keinginan, dan 20% tabungan.']],
                ],
                'is_published' => true,
                'display_order' => 1,
            ]
        );

        Article::firstOrCreate(
            ['slug' => 'mengenal-dana-darurat-dan-cara-menyiapkannya'],
            [
                'id' => (string) Str::uuid(),
                'author_id' => $admin->id,
                'title' => 'Mengenal Dana Darurat dan Cara Menyiapkannya',
                'group' => 'investasi',
                'icon' => 'fa-solid fa-shield-halved',
                'summary' => 'Pahami berapa idealnya cadangan dana darurat yang wajib dimiliki untuk kondisi tak terduga.',
                'sections' => [
                    ['heading' => 'Berapa Besar Dana Darurat?', 'body' => ['Idealnya 3 hingga 6 kali pengeluaran rutin bulanan.']],
                ],
                'is_published' => true,
                'display_order' => 2,
            ]
        );

        // Announcements removed per user request
        DB::table('announcements')->where('title', 'Selamat Datang di Money Record Modern v3.0')->delete();

        // Daily visits for analytics
        $today = now();
        for ($i = 29; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i)->toDateString();
            $count = rand(15, 45);
            for ($k = 0; $k < $count; $k++) {
                $sessionKey = 'sess_'.md5($date.'_'.$k);
                DB::table('visits')->insert([
                    'id' => (string) Str::uuid(),
                    'session_key' => $sessionKey,
                    'user_id' => ($k % 4 === 0) ? $admin->id : null,
                    'path' => ($k % 3 === 0) ? '/dashboard' : '/',
                    'referrer' => ($k % 2 === 0) ? 'https://google.com' : null,
                    'ip_hash' => hash('sha256', '127.0.0.1_'.$k),
                    'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64)',
                    'device' => ($k % 3 === 0) ? 'mobile' : 'desktop',
                    'created_at' => $date.' '.sprintf('%02d:%02d:00', rand(8, 22), rand(0, 59)),
                    'updated_at' => $date.' '.sprintf('%02d:%02d:00', rand(8, 22), rand(0, 59)),
                ]);
            }
        }
    }

    private function seedSharedBookData(User $admin, User $user): void
    {
        $book = \App\Models\SharedBook::firstOrCreate(
            ['name' => 'Keuangan Rumah Tangga'],
            [
                'id' => (string) Str::uuid(),
                'owner_id' => $admin->id,
                'description' => 'Pencatatan kas dan pengeluaran kebutuhan rumah tangga bersama.',
                'icon' => 'fa-solid fa-house-chimney',
                'color' => '#10b981',
            ]
        );

        \App\Models\SharedBookMember::firstOrCreate(
            ['shared_book_id' => $book->id, 'user_id' => $admin->id],
            ['id' => (string) Str::uuid(), 'role' => 'owner']
        );
        \App\Models\SharedBookMember::firstOrCreate(
            ['shared_book_id' => $book->id, 'user_id' => $user->id],
            ['id' => (string) Str::uuid(), 'role' => 'member']
        );

        $kasBersama = Asset::firstOrCreate(
            ['shared_book_id' => $book->id, 'name' => 'Kas Operasional Rumah'],
            [
                'id' => (string) Str::uuid(),
                'user_id' => $admin->id,
                'type' => 'bank',
                'balance' => 4500000,
                'display_order' => 1,
            ]
        );

        $catIuran = Category::firstOrCreate(
            ['shared_book_id' => $book->id, 'name' => 'Iuran & Dana Bulanan', 'type' => 'income'],
            ['id' => (string) Str::uuid(), 'user_id' => $admin->id, 'display_order' => 1]
        );
        $catBelanja = Category::firstOrCreate(
            ['shared_book_id' => $book->id, 'name' => 'Belanja Kebutuhan Dapur', 'type' => 'expense'],
            ['id' => (string) Str::uuid(), 'user_id' => $admin->id, 'display_order' => 2]
        );
        $catListrik = Category::firstOrCreate(
            ['shared_book_id' => $book->id, 'name' => 'Listrik & Utilitas', 'type' => 'expense'],
            ['id' => (string) Str::uuid(), 'user_id' => $admin->id, 'display_order' => 3]
        );

        if (Transaction::where('shared_book_id', $book->id)->count() === 0) {
            Transaction::create([
                'id' => (string) Str::uuid(),
                'user_id' => $admin->id,
                'shared_book_id' => $book->id,
                'asset_id' => $kasBersama->id,
                'category_id' => $catIuran->id,
                'type' => 'income',
                'amount' => 5000000,
                'date' => CarbonImmutable::create(2026, 10, 1)->toDateString(),
                'description' => 'Setoran Awal Kas Bersama',
            ]);

            Transaction::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'shared_book_id' => $book->id,
                'asset_id' => $kasBersama->id,
                'category_id' => $catBelanja->id,
                'type' => 'expense',
                'amount' => 350000,
                'date' => CarbonImmutable::create(2026, 10, 4)->toDateString(),
                'description' => 'Belanja beras dan minyak',
            ]);

            Transaction::create([
                'id' => (string) Str::uuid(),
                'user_id' => $admin->id,
                'shared_book_id' => $book->id,
                'asset_id' => $kasBersama->id,
                'category_id' => $catListrik->id,
                'type' => 'expense',
                'amount' => 150000,
                'date' => CarbonImmutable::create(2026, 10, 8)->toDateString(),
                'description' => 'Beli token listrik rumah',
            ]);
        }
    }
}
