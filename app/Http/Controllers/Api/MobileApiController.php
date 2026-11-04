<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiChat;
use App\Models\FeedbackReport;
use App\Models\BudgetSetting;
use App\Models\Announcement;
use App\Models\UserNotificationRead;
use App\Models\MobileWebSession;
use App\Models\AiProvider;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Setting;
use App\Models\SharedBook;
use App\Models\SharedBookFundRequest;
use App\Models\SharedBookInvitation;
use App\Models\SharedBookMember;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AiClient;
use App\Services\BalanceService;
use App\Services\DebtService;
use App\Services\FinancialContext;
use App\Services\JwtService;
use App\Services\MarkdownSanitizer;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MobileApiController extends Controller
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly BalanceService $balanceService,
        private readonly TransactionService $transactionService,
        private readonly DebtService $debtService,
        private readonly AiClient $aiClient,
        private readonly FinancialContext $aiContext,
        private readonly MarkdownSanitizer $sanitizer,
    ) {}

    /**
     * Registrasi pengguna baru khusus mobile app.
     * Mewajibkan persetujuan terhadap Syarat & Ketentuan serta Kebijakan Privasi.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'                  => ['required', 'string', 'max:100'],
            'username'              => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email'                 => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'terms_and_conditions'  => ['accepted'],
        ], [
            'terms_and_conditions.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan serta Kebijakan Privasi untuk mendaftar.',
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, strip, dan garis bawah tanpa spasi.',
        ]);

        $user = User::create([
            'nama_lengkap'            => $validated['name'],
            'username'                => $validated['username'],
            'email'                   => $validated['email'],
            'password'                => Hash::make($validated['password']),
            'role'                    => 'user',
            'email_verified_at'       => now(),
            'onboarding_completed_at' => now(), // Selesai setup default
        ]);

        // Buat akun kas utama default untuk pengguna baru
        Asset::create([
            'user_id' => $user->id,
            'name'    => 'Kas Utama',
            'type'    => 'cash',
            'balance' => 0,
        ]);

        $token = $this->jwt->generateToken($user, 30);

        return response()->json([
            'status'  => 'success',
            'message' => 'Registrasi akun berhasil.',
            'token'   => $token,
            'user'    => [
                'id'       => $user->id,
                'name'     => $user->nama_lengkap,
                'username' => $user->username,
                'email'    => $user->email,
                'role'     => 'user',
            ],
        ], 201);
    }

    /**
     * Endpoint status & konfigurasi awal app mobile.
     * Mengembalikan info API version, logo URL, force update status, dan URL Play Store.
     */
    /**
     * Endpoint Discovery / Handshake Konfigurasi Mobile (/api/mobile).
     * Melayani auto-discovery base URL, versi API aktif, dan kebijakan pembaruan aplikasi.
     */
    public function discovery(Request $request): JsonResponse
    {
        $apiVersion = Setting::get('mobile.api_version', 'v1');
        $configuredBaseUrl = Setting::get('mobile.api_base_url');

                // Jika request dari local 127.0.0.1 / localhost atau setting belum diset eksplisit, sesuaikan dengan host request saat ini
        $isLocal = in_array($request->getHost(), ['127.0.0.1', 'localhost', '::1']);
        if ($isLocal || empty($configuredBaseUrl)) {
            $configuredBaseUrl = $request->getSchemeAndHttpHost() . '/api/mobile/' . $apiVersion;
        }

        $seoConfig = \App\Support\Seo::config();
        $logoUrl = $seoConfig['organization_logo'] ?: asset('logo/logo-512.png');
        
        $activeRelease = \App\Models\MobileAppRelease::where('is_active', true)->first();
        $latestVersion = $activeRelease?->version ?: Setting::get('mobile.apk_version', '1.5.6');
        $apkSize = $activeRelease?->size ?: Setting::get('mobile.apk_size', '24.5 MB');
        $apkDownloadUrl = url('/download/apk');

        return response()->json([
            'success' => true,
            'data' => [
                'status'             => 'ok',
                'api_version'        => $apiVersion,
                'base_url'           => $configuredBaseUrl,
                'api_path'           => Setting::get('mobile.api_path', '/api/mobile/' . $apiVersion),
                'web_url'            => config('app.url'),
                'server_time'        => now()->toIso8601String(),
                'app_name'           => config('app.name', 'Money Record'),
                'logo_url'           => $logoUrl,
                'favicon_url'        => $seoConfig['favicon'] ?: asset('logo/logo-192.png'),
                'min_app_version'    => Setting::get('mobile.min_version', '1.0.0'),
                'latest_app_version' => $latestVersion,
                'latest_version'     => $latestVersion,
                'apk_download_url'   => $apkDownloadUrl,
                'apk_size'           => $apkSize,
                'force_update'       => (bool) Setting::get('mobile.force_update', false),
                'update_message'     => Setting::get('mobile.update_message', 'Tersedia pembaruan aplikasi.'),
                'maintenance'        => [
                    'active'  => (bool) Setting::get('mobile.maintenance_mode', false),
                    'message' => 'Layanan aplikasi mobile sedang dalam pemeliharaan berkala.',
                ],
                'terms_url'          => route('legal.terms'),
                'privacy_url'        => route('legal.privacy'),
                'endpoints'          => [
                    'discovery' => url('/api/mobile'),
                    'v1'        => url('/api/mobile/v1'),
                ],
            ],
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        $seoConfig = \App\Support\Seo::config();
        $logoUrl = $seoConfig['organization_logo'] ?: asset('logo/logo-512.png');

        $activeRelease = \App\Models\MobileAppRelease::where('is_active', true)->first();
        $latestVersion = $activeRelease?->version ?: Setting::get('mobile.apk_version', '1.5.6');
        $apkSize = $activeRelease?->size ?: Setting::get('mobile.apk_size', '24.5 MB');
        $apkDownloadUrl = url('/download/apk');

        return response()->json([
            'status'             => 'ok',
            'api_version'        => 'mobile-v1',
            'server_time'        => now()->toIso8601String(),
            'app_name'           => config('app.name', 'Money Record'),
            'logo_url'           => $logoUrl,
            'favicon_url'        => $seoConfig['favicon'] ?: asset('logo/logo-192.png'),
            'terms_url'          => route('legal.terms'),
            'privacy_url'        => route('legal.privacy'),
            'min_version'        => Setting::get('mobile.min_version', '1.0.0'),
            'latest_version'     => $latestVersion,
            'latest_app_version' => $latestVersion,
            'apk_download_url'   => $apkDownloadUrl,
            'apk_size'           => $apkSize,
            'force_update'       => (bool) Setting::get('mobile.force_update', false),
            'update_message'     => Setting::get('mobile.update_message', 'Tersedia pembaruan aplikasi.'),
            'playstore_url'      => Setting::get('mobile.playstore_url', 'https://play.google.com/store/apps/details?id=com.beznproject.moneyrecord.mobile'),
        ]);
    }

    /**
     * Login khusus mobile app.
     * Mengizinkan user biasa maupun admin masuk ke aplikasi mobile.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($validated['login']);

        // Cari user berdasarkan username atau email
        $user = User::query()
            ->where('username', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Username/email atau kata sandi tidak cocok.',
            ], 422);
        }

        // Cek Status Pemblokiran
        if ($user->isBlocked()) {
            return response()->json([
                'status'  => 'forbidden',
                'message' => 'Akun Anda sedang ditangguhkan. Silakan hubungi admin.',
            ], 403);
        }

        // Generate JWT Token (30 hari)
        $token = $this->jwt->generateToken($user, 30);

        return response()->json([
            'status'  => 'success',
            'message' => 'Login berhasil.',
            'token'   => $token,
            'user'    => [
                'id'           => $user->id,
                'name'         => $user->nama_lengkap ?? $user->name,
                'username'     => $user->username,
                'email'        => $user->email,
                'role'         => 'user', // Disamarkan sebagai user biasa di mobile
            ],
        ]);
    }

    /**
     * Profil User yang sedang login
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'user'   => [
                'id'       => $user->id,
                'name'     => $user->nama_lengkap ?? $user->name,
                'username' => $user->username,
                'email'    => $user->email,
                'phone'    => $user->no_tlpn ?? '',
                'role'     => 'user',
            ],
        ]);
    }

    /**
     * Data Dasbor Lengkap
     */
    public function createWebSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_path' => ['nullable', 'string', 'max:500'],
            'hours'       => ['nullable', 'integer', 'min:1', 'max:72'],
        ]);

        $user = $request->user();
        $targetPath = $validated['target_path'] ?? 'dashboard';
        $hours = (int) ($validated['hours'] ?? 4);

        $session = MobileWebSession::createSession($user, $targetPath, $hours);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'token'      => $session->token,
                'target_url' => url('/' . $session->token . '/' . ltrim($targetPath, '/')),
                'expires_at' => $session->expires_at->toIso8601String(),
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // 1. Total Saldo dari seluruh aset milik user
        $assets = Asset::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        $totalBalance = $assets->sum('balance');

        // 2. Transaksi bulan ini (Pemasukan & Pengeluaran)
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth   = now()->endOfMonth()->toDateString();

        $monthlyIncome = Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyExpense = Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $netCashflow = $monthlyIncome - $monthlyExpense;

        // 3. 10 Transaksi terbaru
        $recentTransactions = Transaction::query()
            ->with(['asset:id,name', 'category:id,name,icon'])
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn ($trx) => [
                'id'            => $trx->id,
                'type'          => $trx->type,
                'amount'        => (float) $trx->amount,
                'date'          => $trx->date,
                'description'   => $trx->description ?? '',
                'asset_name'    => $trx->asset?->name ?? 'Aset Dihapus',
                'category_name' => $trx->category?->name ?? 'Tanpa Kategori',
            ]);

        // 4. Hutang Piutang aktif (type: 'piutang' & 'hutang', kolom: amount - paid_amount)
        $totalPiutang = Debt::query()
            ->where('user_id', $user->id)
            ->where('type', 'piutang')
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total')
            ->value('total');

        $totalHutang = Debt::query()
            ->where('user_id', $user->id)
            ->where('type', 'hutang')
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total')
            ->value('total');

        return response()->json([
            'status'              => 'success',
            'total_balance'       => (float) $totalBalance,
            'monthly_income'      => (float) $monthlyIncome,
            'monthly_expense'     => (float) $monthlyExpense,
            'net_cashflow'        => (float) $netCashflow,
            'total_piutang'       => (float) $totalPiutang,
            'total_hutang'        => (float) $totalHutang,
            'assets'              => $assets->map(fn ($a) => [
                'id'      => $a->id,
                'name'    => $a->name,
                'type'    => $a->type,
                'balance' => (float) $a->balance,
            ]),
            'recent_transactions' => $recentTransactions,
        ]);
    }

    /**
     * Daftar Riwayat Transaksi (Support filter & pagination)
     */
    public function transactions(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Transaction::query()
            ->with(['asset:id,name', 'category:id,name,icon'])
            ->where('user_id', $user->id);

        if ($request->filled('type') && in_array($request->type, ['income', 'expense', 'transfer'])) {
            $query->where('type', $request->type);
        }

        if ($request->filled('asset_id')) {
            $query->where('asset_id', $request->asset_id);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('description', 'ilike', "%{$q}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'ilike', "%{$q}%"))
                    ->orWhereHas('asset', fn ($a) => $a->where('name', 'ilike', "%{$q}%"));
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $limit = (int) $request->input('limit', 25);
        $transactions = $query->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate($limit);

        $items = collect($transactions->items())->map(fn ($trx) => [
            'id'            => $trx->id,
            'type'          => $trx->type,
            'amount'        => (float) $trx->amount,
            'date'          => $trx->date,
            'description'   => $trx->description ?? '',
            'asset_id'      => $trx->asset_id,
            'category_id'   => $trx->category_id,
            'asset_name'    => $trx->asset?->name ?? 'Aset Dihapus',
            'category_name' => $trx->category?->name ?? 'Tanpa Kategori',
        ]);

        return response()->json([
            'status' => 'success',
            'data'   => $items,
            'meta'   => [
                'current_page' => $transactions->currentPage(),
                'last_page'    => $transactions->lastPage(),
                'total'        => $transactions->total(),
            ],
        ]);
    }

    /**
     * Tambah Transaksi Baru (Support single atau batch rows[])
     */
    public function storeTransaction(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // 1. Dukungan Batch Transaction (Multiple Rows sekaligus)
        if ($request->has('rows') && is_array($request->input('rows'))) {
            $validated = $request->validate([
                'rows'               => ['required', 'array', 'min:1'],
                'rows.*.type'        => ['required', 'in:income,expense'],
                'rows.*.amount'      => ['required', 'numeric', 'min:1'],
                'rows.*.asset_id'    => ['required', 'string'],
                'rows.*.category_id' => ['required', 'string'],
                'rows.*.date'        => ['required', 'date'],
                'rows.*.description' => ['nullable', 'string', 'max:255'],
            ]);

            $created = [];
            \Illuminate\Support\Facades\DB::transaction(function () use ($user, $validated, &$created) {
                foreach ($validated['rows'] as $row) {
                    $asset = Asset::query()->where('user_id', $user->id)->where('id', $row['asset_id'])->firstOrFail();
                    $category = Category::query()->where('user_id', $user->id)->where('id', $row['category_id'])->firstOrFail();

                    $trx = $this->transactionService->create($user, [
                        'type'        => $row['type'],
                        'amount'      => (float) $row['amount'],
                        'asset_id'    => $asset->id,
                        'category_id' => $category->id,
                        'date'        => $row['date'],
                        'description' => $row['description'] ?? '',
                    ]);
                    $created[] = $trx;
                }
            });

            return response()->json([
                'status'  => 'success',
                'message' => count($created) . ' transaksi berhasil dicatat.',
                'data'    => $created,
            ], 201);
        }

        // 2. Single Transaction (Backward compatible)
        $validated = $request->validate([
            'type'        => ['required', 'in:income,expense'],
            'amount'      => ['required', 'numeric', 'min:1'],
            'asset_id'    => ['required', 'string'],
            'category_id' => ['required', 'string'],
            'date'        => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $asset = Asset::query()->where('user_id', $user->id)->where('id', $validated['asset_id'])->firstOrFail();
        $category = Category::query()->where('user_id', $user->id)->where('id', $validated['category_id'])->firstOrFail();

        // Pencegahan duplikasi transaksi offline / retry
        if ($request->filled('client_id')) {
            $existing = Transaction::query()
                ->where('user_id', $user->id)
                ->where('asset_id', $asset->id)
                ->where('category_id', $category->id)
                ->where('type', $validated['type'])
                ->where('amount', \App\Support\Money::parse($validated['amount']))
                ->where('date', $validated['date'])
                ->where('description', $validated['description'] ?? '')
                ->where('created_at', '>=', now()->subMinutes(5))
                ->first();
            if ($existing) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Transaksi telah tercatat sebelumnya (idempotent).',
                    'data'    => $existing,
                ], 200);
            }
        }

        $trx = $this->transactionService->create($user, [
            'type'        => $validated['type'],
            'amount'      => (float) $validated['amount'],
            'asset_id'    => $asset->id,
            'category_id' => $category->id,
            'date'        => $validated['date'],
            'description' => $validated['description'] ?? '',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Transaksi berhasil dicatat.',
            'data'    => $trx,
        ], 201);
    }

    /**
     * Perbarui Transaksi
     */
    public function updateTransaction(Request $request, Transaction $transaction): JsonResponse
    {
        $user = $request->user();
        abort_unless($transaction->user_id === $user->id, 404);

        $validated = $request->validate([
            'type'        => ['required', 'in:income,expense,transfer'],
            'amount'      => ['required', 'numeric', 'min:1'],
            'asset_id'    => ['required', 'string'],
            'category_id' => ['nullable', 'string'],
            'to_asset_id' => ['nullable', 'string'],
            'date'        => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $asset = Asset::query()->where('user_id', $user->id)->where('id', $validated['asset_id'])->firstOrFail();
        if (!empty($validated['category_id'])) {
            Category::query()->where('user_id', $user->id)->where('id', $validated['category_id'])->firstOrFail();
        }

        $updated = $this->transactionService->update($transaction, [
            'type'        => $validated['type'],
            'amount'      => (float) $validated['amount'],
            'asset_id'    => $asset->id,
            'category_id' => $validated['category_id'] ?? null,
            'to_asset_id' => $validated['to_asset_id'] ?? null,
            'date'        => $validated['date'],
            'description' => $validated['description'] ?? '',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Transaksi berhasil diperbarui.',
            'data'    => [
                'id'            => $updated->id,
                'type'          => $updated->type,
                'amount'        => (float) $updated->amount,
                'date'          => $updated->date,
                'description'   => $updated->description ?? '',
                'asset_id'      => $updated->asset_id,
                'category_id'   => $updated->category_id,
                'asset_name'    => $updated->asset?->name ?? '-',
                'category_name' => $updated->category?->name ?? 'Tanpa Kategori',
            ],
        ]);
    }

    /**
     * Hapus Transaksi (Membalik efek saldo secara atomik)
     */
    public function destroyTransaction(Request $request, Transaction $transaction): JsonResponse
    {
        $user = $request->user();
        abort_unless($transaction->user_id === $user->id, 404);

        $this->transactionService->delete($transaction);

        return response()->json([
            'status'  => 'success',
            'message' => 'Transaksi berhasil dihapus.',
        ]);
    }

    /**
     * Daftar Aset & Rekening
     */
    public function assets(Request $request): JsonResponse
    {
        $assets = Asset::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get()
            ->map(fn ($a) => [
                'id'            => $a->id,
                'name'          => $a->name,
                'type'          => $a->type,
                'balance'       => (float) $a->balance,
                'display_order' => $a->display_order,
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => $assets,
        ]);
    }

    /**
     * Tambah Aset / Dompet Baru
     */
    public function storeAsset(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'type'    => ['required', 'in:cash,bank,investment,other,ewallet'],
            'balance' => ['nullable', 'numeric'],
        ]);

        $type = $validated['type'] === 'ewallet' ? 'other' : $validated['type'];

        $asset = Asset::create([
            'user_id'       => $user->id,
            'name'          => $validated['name'],
            'type'          => $type,
            'balance'       => \App\Support\Money::parse($validated['balance'] ?? 0),
            'display_order' => (int) Asset::query()->where('user_id', $user->id)->max('display_order') + 1,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Aset "'.$asset->name.'" berhasil ditambahkan.',
            'data'    => [
                'id'            => $asset->id,
                'name'          => $asset->name,
                'type'          => $asset->type,
                'balance'       => (float) $asset->balance,
                'display_order' => $asset->display_order,
            ],
        ], 201);
    }

    /**
     * Perbarui Aset / Dompet
     */
    public function updateAsset(Request $request, Asset $asset): JsonResponse
    {
        $user = $request->user();
        abort_unless($asset->user_id === $user->id, 404);

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'type'    => ['required', 'in:cash,bank,investment,other,ewallet'],
            'balance' => ['nullable', 'numeric'],
        ]);

        $type = $validated['type'] === 'ewallet' ? 'other' : $validated['type'];
        $updateData = [
            'name' => $validated['name'],
            'type' => $type,
        ];

        if (array_key_exists('balance', $validated) && $validated['balance'] !== null) {
            $updateData['balance'] = \App\Support\Money::parse($validated['balance']);
        }

        $asset->update($updateData);

        return response()->json([
            'status'  => 'success',
            'message' => 'Aset "'.$asset->name.'" berhasil diperbarui.',
            'data'    => [
                'id'            => $asset->id,
                'name'          => $asset->name,
                'type'          => $asset->type,
                'balance'       => (float) $asset->balance,
                'display_order' => $asset->display_order,
            ],
        ]);
    }

    /**
     * Hapus Aset / Dompet (Hanya bila saldo sudah 0)
     */
    public function destroyAsset(Request $request, Asset $asset): JsonResponse
    {
        $user = $request->user();
        abort_unless($asset->user_id === $user->id, 404);

        if ((float) $asset->balance !== 0.0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aset "'.$asset->name.'" masih memiliki saldo. Pindahkan atau nolkan saldonya terlebih dahulu.',
            ], 422);
        }

        $asset->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Aset berhasil dihapus.',
        ]);
    }

    /**
     * Daftar Kategori (Income / Expense)
     */
    public function categories(Request $request): JsonResponse
    {
        $categories = Category::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data'   => $categories,
        ]);
    }

    /**
     * Tambah Kategori Baru
     */
    public function storeCategory(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'type'  => ['required', 'in:income,expense'],
            'icon'  => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $exists = Category::query()
            ->where('user_id', $user->id)
            ->where('name', $validated['name'])
            ->where('type', $validated['type'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kategori dengan nama tersebut sudah ada untuk jenis ini.',
            ], 422);
        }

        $palette = \App\Support\CategoryTemplates::paletteAt($validated['type'], (new Category)->nextDisplayOrder($user->id, $validated['type']));

        $category = Category::create([
            'user_id'       => $user->id,
            'name'          => $validated['name'],
            'type'          => $validated['type'],
            'icon'          => $validated['icon'] ?? $palette['icon'],
            'color'         => $validated['color'] ?? $palette['color'],
            'display_order' => (new Category)->nextDisplayOrder($user->id, $validated['type']),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Kategori "'.$category->name.'" berhasil ditambahkan.',
            'data'    => $category,
        ], 201);
    }

    /**
     * Perbarui Kategori
     */
    public function updateCategory(Request $request, Category $category): JsonResponse
    {
        $user = $request->user();
        abort_unless($category->user_id === $user->id, 404);

        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'type'  => ['required', 'in:income,expense'],
            'icon'  => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $category->update([
            'name'  => $validated['name'],
            'type'  => $validated['type'],
            'icon'  => $validated['icon'] ?? $category->icon,
            'color' => $validated['color'] ?? $category->color,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Kategori berhasil diperbarui.',
            'data'    => $category,
        ]);
    }

    /**
     * Hapus Kategori
     */
    public function destroyCategory(Request $request, Category $category): JsonResponse
    {
        $user = $request->user();
        abort_unless($category->user_id === $user->id, 404);

        $category->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }

    /**
     * Daftar Hutang & Piutang (dengan ringkasan total sisa)
     */
    public function debts(Request $request): JsonResponse
    {
        $user = $request->user();

        $rows = Debt::query()
            ->ownedBy($user->id)
            ->with(['asset:id,name', 'contact:id,name', 'payments'])
            ->orderByRaw(
                "CASE status WHEN 'unpaid' THEN 1 WHEN 'partial' THEN 2 "
                ."WHEN 'paid' THEN 3 ELSE 4 END"
            )
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->get()
            ->map(fn ($d) => [
                'id'           => $d->id,
                'name'         => $d->name,
                'type'         => $d->type,
                'amount'       => (float) $d->amount,
                'paid_amount'  => (float) $d->paid_amount,
                'remaining'    => (float) max(0, $d->amount - $d->paid_amount),
                'status'       => $d->status,
                'date'         => $d->date ? $d->date->toDateString() : null,
                'due_date'     => $d->due_date ? $d->due_date->toDateString() : null,
                'is_overdue'   => $d->isOverdue(),
                'party_name'   => $d->name,
                'contact_name' => $d->contact?->name ?? $d->name,
                'asset_name'   => $d->asset?->name ?? '-',
                'notes'        => $d->description ?? ($d->notes ?? ''),
            ]);

        $outstanding = Debt::query()->ownedBy($user->id)->outstanding();
        $sisaPerJenis = (clone $outstanding)
            ->selectRaw('type, COALESCE(SUM(amount - paid_amount), 0) as sisa')
            ->groupBy('type')
            ->pluck('sisa', 'type');

        return response()->json([
            'status'        => 'success',
            'data'          => $rows,
            'total_piutang' => (float) ($sisaPerJenis[Debt::TYPE_PIUTANG] ?? 0),
            'total_hutang'  => (float) ($sisaPerJenis[Debt::TYPE_HUTANG] ?? 0),
        ]);
    }

    /**
     * Tambah Catatan Hutang / Piutang Baru
     */
    public function storeDebt(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'type'         => ['required', 'in:piutang,hutang'],
            'name'         => ['required', 'string', 'max:100'],
            'amount'       => ['required', 'numeric', 'min:1'],
            'asset_id'     => ['required', 'string'],
            'date'         => ['required', 'date'],
            'due_date'     => ['nullable', 'date'],
            'notes'        => ['nullable', 'string', 'max:500'],
            'description'  => ['nullable', 'string', 'max:1000'],
        ]);

        $debt = $this->debtService->create($user, [
            'type'        => $validated['type'],
            'name'        => $validated['name'],
            'amount'      => (float) $validated['amount'],
            'asset_id'    => $validated['asset_id'],
            'date'        => $validated['date'],
            'due_date'    => $validated['due_date'] ?? null,
            'description' => $validated['description'] ?? ($validated['notes'] ?? ''),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Catatan hutang/piutang berhasil disimpan.',
            'data'    => $debt,
        ], 201);
    }

    /**
     * Bayar / Cicil Hutang atau Terima Piutang
     */
    public function payDebt(Request $request, Debt $debt): JsonResponse
    {
        $user = $request->user();
        abort_unless($debt->user_id === $user->id, 404);

        $validated = $request->validate([
            'amount'   => ['required', 'numeric', 'min:1'],
            'asset_id' => ['required', 'string'],
            'date'     => ['required', 'date'],
            'notes'    => ['nullable', 'string', 'max:255'],
        ]);

        $payment = $this->debtService->recordPayment(
            $debt,
            (float) $validated['amount'],
            (string) $validated['date'],
            $validated['asset_id'] ?? null,
            $validated['notes'] ?? null
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Pembayaran hutang/piutang berhasil dicatat.',
            'data'    => $payment,
        ]);
    }

    /**
     * Daftar Buku Kas Bersama (Catat Bersama)
     */
    public function sharedBooks(Request $request): JsonResponse
    {
        $user = $request->user();
        $books = $user->allSharedBooks()
            ->withCount(['members', 'transactions'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($b) => [
                'id'                 => $b->id,
                'name'               => $b->name,
                'description'        => $b->description ?? '',
                'currency'           => $b->currency ?? 'IDR',
                'is_owner'           => $b->owner_id === $user->id,
                'members_count'      => $b->members_count,
                'transactions_count' => $b->transactions_count,
                'created_at'         => $b->created_at?->toDateString(),
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => $books,
        ]);
    }

    /**
     * Cari Pengguna untuk Diundang ke Buku Kas Bersama
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (strlen($q) < 1) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $user = $request->user();
        $users = User::query()
            ->where('id', '!=', $user->id)
            ->where(function ($query) use ($q) {
                $query->where('username', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            })
            ->limit(15)
            ->get(['id', 'username', 'nama_lengkap', 'email'])
            ->map(fn ($u) => [
                'id'       => $u->id,
                'username' => $u->username,
                'name'     => $u->nama_lengkap ?? $u->username,
                'email'    => $u->email,
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => $users,
        ]);
    }

    /**
     * Buat Buku Kas Bersama Baru (Wajib minimal 1 anggota tambahan yang diundang)
     */
    public function storeSharedBook(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'description'      => ['nullable', 'string', 'max:255'],
            'member_usernames' => ['nullable', 'array'],
            'member_usernames.*' => ['string'],
            'members'          => ['nullable'], // Support string comma-separated or array
        ]);

        // Kumpulkan list username anggota yang diundang
        $usernames = [];
        if (!empty($validated['member_usernames']) && is_array($validated['member_usernames'])) {
            $usernames = $validated['member_usernames'];
        } elseif (!empty($request->input('members'))) {
            $raw = $request->input('members');
            if (is_array($raw)) {
                $usernames = $raw;
            } else {
                $usernames = array_filter(array_map('trim', preg_split('/[\s,]+/', (string) $raw)));
            }
        }

        $invitedUsers = User::query()
            ->whereIn('username', $usernames)
            ->where('id', '!=', $user->id)
            ->get();

        if ($invitedUsers->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Catat Bersama wajib memiliki minimal 1 anggota tambahan yang diundang. Silakan cari dan tambahkan anggota.',
            ], 422);
        }

        $book = SharedBook::create([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? '',
            'owner_id'    => $user->id,
            'currency'    => 'IDR',
        ]);

        // Tambah owner sebagai anggota
        SharedBookMember::firstOrCreate([
            'shared_book_id' => $book->id,
            'user_id'        => $user->id,
            'role'           => 'owner',
        ]);

        // Kirim undangan ke anggota yang diundang (memerlukan persetujuan)
        foreach ($invitedUsers as $memberUser) {
            SharedBookInvitation::firstOrCreate([
                'shared_book_id' => $book->id,
                'invitee_id'     => $memberUser->id,
            ], [
                'inviter_id'     => $user->id,
                'status'         => 'pending',
                'role'           => 'member',
            ]);
        }

        // Buat Aset Kas Bersama Default
        Asset::create([
            'user_id'        => $user->id,
            'shared_book_id' => $book->id,
            'name'           => 'Kas Bersama',
            'type'           => 'cash',
            'balance'        => 0,
            'display_order'  => 1,
        ]);

        // Buat Kategori Bersama Default
        $defaultCategories = [
            ['name' => 'Kas / Iuran Anggota', 'type' => 'income'],
            ['name' => 'Operasional & Konsumsi', 'type' => 'expense'],
            ['name' => 'Belanja Bersama', 'type' => 'expense'],
            ['name' => 'Transportasi & Logistik', 'type' => 'expense'],
        ];
        foreach ($defaultCategories as $i => $cat) {
            Category::create([
                'user_id'        => $user->id,
                'shared_book_id' => $book->id,
                'name'           => $cat['name'],
                'type'           => $cat['type'],
                'display_order'  => $i + 1,
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Catat Bersama berhasil dibuat bersama ' . $invitedUsers->count() . ' anggota.',
            'data'    => $book,
        ], 201);
    }

    /**
     * Detail Buku Kas Bersama & Anggota
     */
    public function showSharedBook(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        $book->load(['members:id,nama_lengkap,username,email']);

        $recentTransactions = Transaction::query()
            ->where('shared_book_id', $book->id)
            ->with(['asset:id,name', 'category:id,name', 'user:id,nama_lengkap,username'])
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->map(fn ($t) => [
                'id'            => $t->id,
                'type'          => $t->type,
                'amount'        => (float) $t->amount,
                'date'          => $t->date,
                'description'   => $t->description ?? '',
                'creator_name'  => $t->user?->nama_lengkap ?? $t->user?->username ?? 'Anggota',
                'category_name' => $t->category?->name ?? 'Tanpa Kategori',
                'asset_name'    => $t->asset?->name ?? '-',
            ]);

        // Ambil aset dan kategori buku bersama (atau aset user jika belum ada)
        $assets = $book->assets()->get(['id', 'name', 'type', 'balance']);
        if ($assets->isEmpty()) {
            $assets = Asset::query()->where('user_id', $user->id)->get(['id', 'name', 'type', 'balance']);
        }

        $categories = $book->categories()->get(['id', 'name', 'type', 'icon']);
        if ($categories->isEmpty()) {
            $categories = Category::query()->where('user_id', $user->id)->get(['id', 'name', 'type', 'icon']);
        }

        $totalSaldo = (float) $book->assets()->sum('balance');

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'                  => $book->id,
                'name'                => $book->name,
                'description'         => $book->description ?? '',
                'icon'                => $book->icon ?? 'fa-solid fa-users-rectangle',
                'color'               => $book->color ?? '#f97316',
                'is_owner'            => $book->owner_id === $user->id,
                'total_saldo'         => $totalSaldo,
                'members'             => $book->members->map(fn ($m) => [
                    'user_id'  => $m->id,
                    'name'     => $m->nama_lengkap ?? $m->username ?? 'Member',
                    'username' => $m->username ?? '',
                    'role'     => $m->pivot?->role ?? 'member',
                ]),
                'pending_invitations' => SharedBookInvitation::where('shared_book_id', $book->id)
                    ->where('status', 'pending')
                    ->with('invitee:id,nama_lengkap,username')
                    ->latest()
                    ->get()
                    ->map(fn ($inv) => [
                        'id'         => $inv->id,
                        'user_id'    => $inv->invitee_id,
                        'name'       => $inv->invitee?->nama_lengkap ?? $inv->invitee?->username ?? 'User',
                        'username'   => $inv->invitee?->username ?? '',
                        'role'       => $inv->role ?? 'member',
                        'created_at' => $inv->created_at?->toIso8601String(),
                    ]),
                'incoming_fund_requests' => SharedBookFundRequest::where('shared_book_id', $book->id)
                    ->where('target_user_id', $user->id)
                    ->where('status', 'pending')
                    ->with('requester:id,nama_lengkap,username')
                    ->latest()
                    ->get()
                    ->map(fn ($r) => [
                        'id'                 => $r->id,
                        'requester_id'       => $r->requester_id,
                        'requester_name'     => $r->requester?->nama_lengkap ?? $r->requester?->username ?? 'Anggota',
                        'requester_username' => $r->requester?->username ?? '',
                        'amount'             => (int) $r->amount,
                        'description'        => $r->description ?? '',
                        'status'             => $r->status,
                        'created_at'         => $r->created_at?->toIso8601String(),
                    ]),
                'outgoing_fund_requests' => SharedBookFundRequest::where('shared_book_id', $book->id)
                    ->where('requester_id', $user->id)
                    ->where('status', 'pending')
                    ->with('targetUser:id,nama_lengkap,username')
                    ->latest()
                    ->get()
                    ->map(fn ($r) => [
                        'id'                   => $r->id,
                        'target_user_id'       => $r->target_user_id,
                        'target_user_name'     => $r->targetUser?->nama_lengkap ?? $r->targetUser?->username ?? 'Anggota',
                        'target_user_username' => $r->targetUser?->username ?? '',
                        'amount'               => (int) $r->amount,
                        'description'          => $r->description ?? '',
                        'status'               => $r->status,
                        'created_at'           => $r->created_at?->toIso8601String(),
                    ]),
                'assets'              => $assets,
                'personal_assets'     => Asset::query()->where('user_id', $user->id)->whereNull('shared_book_id')->orderBy('display_order')->orderBy('name')->get(['id', 'name', 'type', 'balance']),
                'categories'          => $categories,
                'recent_transactions' => $recentTransactions,
            ],
        ]);
    }

    /**
     * Tambah Anggota Baru ke Catat Bersama yang Sudah Ada
     */
    public function addSharedBookMember(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403, 'Anda bukan anggota dari Catatan Bersama ini.');

        $validated = $request->validate([
            'username' => ['required', 'string'],
        ]);

        $targetUser = User::where('username', trim($validated['username']))->first();
        if (!$targetUser) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengguna dengan username "' . $validated['username'] . '" tidak ditemukan.',
            ], 404);
        }

        if ($book->isMember($targetUser)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengguna "' . $targetUser->username . '" sudah menjadi anggota.',
            ], 422);
        }

        if ($targetUser->id === $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda sudah menjadi anggota di buku kas ini.',
            ], 422);
        }

        $existingInv = SharedBookInvitation::where('shared_book_id', $book->id)
            ->where('invitee_id', $targetUser->id)
            ->where('status', 'pending')
            ->first();

        if ($existingInv) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Undangan untuk "' . $targetUser->username . '" sudah pernah dikirim dan sedang menunggu persetujuan.',
            ], 422);
        }

        $inv = SharedBookInvitation::create([
            'shared_book_id' => $book->id,
            'inviter_id'     => $user->id,
            'invitee_id'     => $targetUser->id,
            'status'         => 'pending',
            'role'           => 'member',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Undangan berhasil dikirim ke @' . $targetUser->username . '. Menunggu persetujuan pengguna.',
            'data'    => [
                'invitation_id' => $inv->id,
                'user_id'       => $targetUser->id,
                'name'          => $targetUser->nama_lengkap ?? $targetUser->username,
                'username'      => $targetUser->username,
                'role'          => 'member',
                'status'        => 'pending',
            ],
        ], 201);
    }

    /**
     * Hapus / Keluarkan Anggota dari Catat Bersama
     */
    /**
     * Daftar Undangan Masuk Catat Bersama untuk User yang Sedang Login
     */
    public function invitations(Request $request): JsonResponse
    {
        $user = $request->user();
        $invitations = SharedBookInvitation::query()
            ->where('invitee_id', $user->id)
            ->where('status', 'pending')
            ->whereHas('book')
            ->with(['book:id,name,description,currency', 'inviter:id,nama_lengkap,username'])
            ->latest()
            ->get()
            ->map(fn ($inv) => [
                'id'               => $inv->id,
                'book_id'          => $inv->shared_book_id,
                'book_name'        => $inv->book?->name ?? 'Catat Bersama',
                'book_description' => $inv->book?->description ?? '',
                'inviter_name'     => $inv->inviter?->nama_lengkap ?? $inv->inviter?->username ?? 'Pengguna',
                'inviter_username' => $inv->inviter?->username ?? '',
                'role'             => $inv->role ?? 'member',
                'status'           => $inv->status,
                'created_at'       => $inv->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => $invitations,
        ]);
    }

    /**
     * Terima Undangan Catat Bersama
     */
    public function acceptInvitation(Request $request, SharedBookInvitation $invitation): JsonResponse
    {
        $user = $request->user();
        if ($invitation->invitee_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak berhak mengakses undangan ini.',
            ], 403);
        }

        if ($invitation->status !== 'pending') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Undangan tidak ditemukan atau sudah pernah ditanggapi.',
            ], 404);
        }

        $book = $invitation->book;
        if (!$book) {
            $invitation->delete();
            return response()->json([
                'status'  => 'error',
                'message' => 'Catatan bersama ini sudah tidak tersedia atau telah dihapus.',
            ], 404);
        }

        $invitation->update(['status' => 'accepted']);

        if (!$book->hasMember($user)) {
            SharedBookMember::firstOrCreate([
                'shared_book_id' => $book->id,
                'user_id'        => $user->id,
            ], [
                'role'           => $invitation->role ?? 'member',
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Undangan berhasil disetujui! Anda sekarang tergabung dalam Catat Bersama "' . ($book->name ?? '') . '".',
            'data'    => [
                'book_id'   => $book->id,
                'book_name' => $book->name,
            ],
        ]);
    }

    /**
     * Tolak Undangan Catat Bersama
     */
    public function rejectInvitation(Request $request, SharedBookInvitation $invitation): JsonResponse
    {
        $user = $request->user();
        if ($invitation->invitee_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak berhak mengakses undangan ini.',
            ], 403);
        }

        if ($invitation->status !== 'pending') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Undangan tidak ditemukan atau sudah pernah ditanggapi.',
            ], 404);
        }

        $invitation->update(['status' => 'rejected']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Undangan berhasil ditolak.',
        ]);
    }

    /**
     * Update Pengaturan Catat Bersama (Nama, Deskripsi, Ikon, Warna)
     */
    public function updateSharedBook(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        if ($book->owner_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Hanya pemilik yang dapat mengubah pengaturan Catatan Bersama.',
            ], 403);
        }

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon'        => ['nullable', 'string', 'max:80'],
            'color'       => ['nullable', 'string', 'max:30'],
        ]);

        $book->update([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
            'icon'        => $validated['icon'] ?? $book->icon,
            'color'       => $validated['color'] ?? $book->color,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaturan Catat Bersama "' . $book->name . '" berhasil diperbarui.',
            'data'    => [
                'id'          => $book->id,
                'name'        => $book->name,
                'description' => $book->description ?? '',
                'icon'        => $book->icon,
                'color'       => $book->color,
            ],
        ]);
    }

    /**
     * Hapus Catat Bersama (Danger Zone - Khusus Owner)
     */
    public function destroySharedBook(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        if ($book->owner_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Hanya pemilik yang dapat menghapus Catatan Bersama.',
            ], 403);
        }

        $bookName = $book->name;

        \Illuminate\Support\Facades\DB::transaction(function () use ($book) {
            $book->transactions()->delete();
            $book->assets()->delete();
            $book->categories()->delete();
            $book->invitations()->delete();
            $book->bookMembers()->delete();
            $book->delete();
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Catat Bersama "' . $bookName . '" beserta seluruh riwayat transaksi & aset di dalamnya berhasil dihapus secara permanen.',
        ]);
    }

    /**
     * Keluar dari Catat Bersama (Member non-owner)
     */
    public function leaveSharedBook(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->hasMember($user), 403, 'Anda bukan anggota dari Catatan Bersama ini.');

        if ($book->owner_id === $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pemilik tidak dapat keluar dari Catatan Bersama. Gunakan opsi hapus jika buku tidak lagi digunakan.',
            ], 422);
        }

        SharedBookMember::where('shared_book_id', $book->id)
            ->where('user_id', $user->id)
            ->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Anda telah berhasil keluar dari Catat Bersama "' . $book->name . '".',
        ]);
    }

    public function removeSharedBookMember(Request $request, SharedBook $book, User $memberUser): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        if ($book->owner_id !== $user->id && $user->id !== $memberUser->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Hanya pemilik Catat Bersama yang dapat mengeluarkan anggota.',
            ], 403);
        }

        if ($memberUser->id === $book->owner_id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pemilik buku bersama tidak dapat dihapus.',
            ], 422);
        }

        SharedBookMember::query()
            ->where('shared_book_id', $book->id)
            ->where('user_id', $memberUser->id)
            ->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Anggota berhasil dikeluarkan dari Catatan Bersama.',
        ]);
    }

    /**
     * Riwayat Transaksi Lengkap Catat Bersama
     */
    public function sharedBookTransactions(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        $query = Transaction::query()
            ->where('shared_book_id', $book->id)
            ->with(['asset:id,name', 'category:id,name', 'user:id,nama_lengkap,username']);

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }
        if ($request->filled('start_date')) {
            $query->where('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('date', '<=', $request->end_date);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('description', 'like', "%{$q}%");
        }

        $list = $query->orderByDesc('date')->orderByDesc('created_at')->limit(100)->get()
            ->map(fn ($t) => [
                'id'            => $t->id,
                'type'          => $t->type,
                'amount'        => (float) $t->amount,
                'date'          => $t->date,
                'description'   => $t->description ?? '',
                'creator_name'  => $t->user?->nama_lengkap ?? $t->user?->username ?? 'Anggota',
                'category_name' => $t->category?->name ?? 'Tanpa Kategori',
                'asset_name'    => $t->asset?->name ?? '-',
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => $list,
        ]);
    }

    /**
     * Analisis Finansial Catat Bersama
     */
    public function sharedBookAnalysis(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->endOfMonth()->toDateString());

        $trxQuery = $book->transactions()
            ->whereBetween('date', [$startDate, $endDate]);

        $income = (float) (clone $trxQuery)->where('type', 'income')->sum('amount');
        $expense = (float) (clone $trxQuery)->where('type', 'expense')->sum('amount');
        $net = $income - $expense;

        // Breakdown Kategori Pengeluaran
        $perKategori = $book->transactions()
            ->whereBetween('transactions.date', [$startDate, $endDate])
            ->where('transactions.type', 'expense')
            ->whereNotNull('transactions.category_id')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw('categories.name as name, SUM(transactions.amount) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($c) => [
                'name'  => $c->name,
                'total' => (float) $c->total,
            ]);

        // Total Saldo Buku Kas Bersama
        $assets = $book->assets()->get();
        $totalSaldo = (float) $assets->sum('balance');

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total_saldo'         => $totalSaldo,
                'income'              => $income,
                'expense'             => $expense,
                'net'                 => $net,
                'start_date'          => $startDate,
                'end_date'            => $endDate,
                'expense_by_category' => $perKategori,
            ],
        ]);
    }

    /**
     * Catat Transaksi di Buku Kas Bersama
     */
    public function storeSharedBookTransaction(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        $validated = $request->validate([
            'type'        => ['required', 'in:income,expense'],
            'amount'      => ['required', 'numeric', 'min:1'],
            'asset_id'    => ['required', 'string'],
            'category_id' => ['nullable', 'string'],
            'date'        => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $amount = (int) $validated['amount'];
        $rawAssetId = (string) $validated['asset_id'];

        $categoryId = null;
        if (!empty($validated['category_id'])) {
            $cat = $book->categories()->find($validated['category_id'])
                ?? Category::query()->where('user_id', $user->id)->where('id', $validated['category_id'])->first();
            $categoryId = $cat?->id;
        }

        $trx = null;

        if ($validated['type'] === 'expense') {
            // PENGELUARAN: Hanya memotong saldo kas bersama, TIDAK memotong aset pribadi
            $cleanAssetId = str_starts_with($rawAssetId, 'shared:') ? substr($rawAssetId, 7) : $rawAssetId;
            $sharedAsset = $book->assets()->find($cleanAssetId) ?? $book->assets()->first();

            if (!$sharedAsset) {
                $sharedAsset = Asset::create([
                    'user_id'        => $book->owner_id,
                    'shared_book_id' => $book->id,
                    'name'           => 'Kas Bersama',
                    'type'           => 'cash',
                    'balance'        => 0,
                    'display_order'  => 1,
                ]);
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($user, $book, $validated, $sharedAsset, $categoryId, $amount, &$trx) {
                // 1. Kurangi saldo kas bersama
                $sharedAsset->decrement('balance', $amount);

                // 2. Catat transaksi pengeluaran buku bersama
                $trx = Transaction::create([
                    'user_id'        => $user->id,
                    'shared_book_id' => $book->id,
                    'type'           => 'expense',
                    'amount'         => $amount,
                    'asset_id'       => $sharedAsset->id,
                    'category_id'    => $categoryId,
                    'date'           => $validated['date'],
                    'description'    => $validated['description'] ?? '',
                ]);
            });

            return response()->json([
                'status'  => 'success',
                'message' => 'Pengeluaran kas bersama berhasil dicatat.',
                'data'    => $trx,
            ], 201);
        }

        // PEMASUKAN: Ambil dari aset pribadi untuk disetorkan ke kas bersama
        $cleanAssetId = str_starts_with($rawAssetId, 'personal:') ? substr($rawAssetId, 9) : $rawAssetId;
        $personalAsset = Asset::query()
            ->where('user_id', $user->id)
            ->whereNull('shared_book_id')
            ->find($cleanAssetId);

        if (!$personalAsset) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aset pribadi sumber dana tidak ditemukan.',
            ], 422);
        }

        $sharedAsset = $book->assets()->first();
        if (!$sharedAsset) {
            $sharedAsset = Asset::create([
                'user_id'        => $book->owner_id,
                'shared_book_id' => $book->id,
                'name'           => 'Kas Bersama',
                'type'           => 'cash',
                'balance'        => 0,
                'display_order'  => 1,
            ]);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $book, $validated, $sharedAsset, $personalAsset, $categoryId, $amount, &$trx) {
            // 1. Potong saldo aset pribadi
            $personalAsset->decrement('balance', $amount);

            $personalCat = Category::firstOrCreate([
                'user_id' => $user->id,
                'name'    => 'Catat Bersama',
                'type'    => 'expense',
            ], [
                'icon'  => 'fa-solid fa-users',
                'color' => '#f97316',
            ]);

            // 2. Transaksi pengeluaran pribadi
            Transaction::create([
                'user_id'        => $user->id,
                'shared_book_id' => null,
                'type'           => 'expense',
                'amount'         => $amount,
                'date'           => $validated['date'],
                'asset_id'       => $personalAsset->id,
                'category_id'    => $personalCat->id,
                'description'    => "[Catat Bersama - {$book->name}] " . ($validated['description'] ?: 'Setoran kas bersama'),
            ]);

            // 3. Tambah saldo kas bersama
            $sharedAsset->increment('balance', $amount);

            // 4. Transaksi pemasukan kas bersama
            $trx = Transaction::create([
                'user_id'        => $user->id,
                'shared_book_id' => $book->id,
                'type'           => 'income',
                'amount'         => $amount,
                'asset_id'       => $sharedAsset->id,
                'category_id'    => $categoryId,
                'date'           => $validated['date'],
                'description'    => $validated['description'] ?: ('Setoran kas dari ' . ($user->nama_lengkap ?: $user->username)),
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Setoran ke kas bersama berhasil dicatat.',
            'data'    => $trx,
        ], 201);
    }

    /**
     * Buat Permintaan Saldo ke Anggota Lain (Mobile API)
     */
    public function storeFundRequest(Request $request, SharedBook $book): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        $validated = $request->validate([
            'target_user_id' => ['required', 'string'],
            'amount'         => ['required', 'numeric', 'min:1'],
            'description'    => ['nullable', 'string', 'max:255'],
        ]);

        $targetUser = $book->members()->where('users.id', $validated['target_user_id'])->first();
        if (!$targetUser) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anggota yang dipilih tidak ditemukan dalam buku kas ini.',
            ], 422);
        }

        if ($targetUser->id === $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak dapat meminta saldo ke akun sendiri.',
            ], 422);
        }

        $fundRequest = SharedBookFundRequest::create([
            'shared_book_id' => $book->id,
            'requester_id'   => $user->id,
            'target_user_id' => $targetUser->id,
            'amount'         => (int) $validated['amount'],
            'description'    => $validated['description'] ?? null,
            'status'         => 'pending',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Permintaan saldo berhasil dikirim ke ' . ($targetUser->nama_lengkap ?: $targetUser->username) . '.',
            'data'    => $fundRequest,
        ], 201);
    }

    /**
     * Setujui Permintaan Saldo (Mobile API)
     */
    public function acceptFundRequest(Request $request, SharedBook $book, SharedBookFundRequest $fundRequest): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        if ($fundRequest->shared_book_id !== $book->id || $fundRequest->target_user_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak berhak menyetujui permintaan ini.',
            ], 403);
        }

        if ($fundRequest->status !== 'pending') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permintaan ini sudah tidak pending.',
            ], 422);
        }

        $validated = $request->validate([
            'asset_id' => ['required', 'string'],
        ]);

        $rawAssetId = (string) $validated['asset_id'];
        $cleanAssetId = str_starts_with($rawAssetId, 'personal:') ? substr($rawAssetId, 9) : $rawAssetId;

        $personalAsset = Asset::query()
            ->where('user_id', $user->id)
            ->whereNull('shared_book_id')
            ->find($cleanAssetId);

        if (!$personalAsset) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aset pribadi sumber pembayaran tidak ditemukan.',
            ], 422);
        }

        $sharedAsset = $book->assets()->first();
        if (!$sharedAsset) {
            $sharedAsset = Asset::create([
                'user_id'        => $book->owner_id,
                'shared_book_id' => $book->id,
                'name'           => 'Kas Bersama',
                'type'           => 'cash',
                'balance'        => 0,
                'display_order'  => 1,
            ]);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $book, $fundRequest, $personalAsset, $sharedAsset) {
            $amount = (int) $fundRequest->amount;

            // 1. Potong saldo aset pribadi anggota yang menyetujui
            $personalAsset->decrement('balance', $amount);

            $personalCat = Category::firstOrCreate([
                'user_id' => $user->id,
                'name'    => 'Catat Bersama',
                'type'    => 'expense',
            ], [
                'icon'  => 'fa-solid fa-users',
                'color' => '#f97316',
            ]);

            $requesterName = $fundRequest->requester?->nama_lengkap ?: $fundRequest->requester?->username ?: 'Anggota';

            // Catat pengeluaran pribadi
            Transaction::create([
                'user_id'        => $user->id,
                'shared_book_id' => null,
                'type'           => 'expense',
                'amount'         => $amount,
                'date'           => now()->toDateString(),
                'asset_id'       => $personalAsset->id,
                'category_id'    => $personalCat->id,
                'description'    => "[Catat Bersama - {$book->name}] Iuran/Permintaan dana dari {$requesterName}" . ($fundRequest->description ? " ({$fundRequest->description})" : ""),
            ]);

            // 2. Tambah saldo kas bersama
            $sharedAsset->increment('balance', $amount);

            // 3. Catat pemasukan di catatan bersama
            $sharedTrx = Transaction::create([
                'user_id'        => $user->id,
                'shared_book_id' => $book->id,
                'type'           => 'income',
                'amount'         => $amount,
                'date'           => now()->toDateString(),
                'asset_id'       => $sharedAsset->id,
                'description'    => "Setoran kas dari " . ($user->nama_lengkap ?: $user->username) . ($fundRequest->description ? " - {$fundRequest->description}" : ""),
            ]);

            // 4. Update status permintaan
            $fundRequest->update([
                'status'          => 'accepted',
                'source_asset_id' => $personalAsset->id,
                'transaction_id'  => $sharedTrx->id,
                'responded_at'    => now(),
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Permintaan saldo berhasil disetujui dan saldo Anda telah disetorkan.',
            'data'    => $fundRequest->fresh(),
        ]);
    }

    /**
     * Tolak Permintaan Saldo (Mobile API)
     */
    public function rejectFundRequest(Request $request, SharedBook $book, SharedBookFundRequest $fundRequest): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        if ($fundRequest->shared_book_id !== $book->id || $fundRequest->target_user_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak berhak menolak permintaan ini.',
            ], 403);
        }

        if ($fundRequest->status !== 'pending') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permintaan ini sudah tidak pending.',
            ], 422);
        }

        $fundRequest->update([
            'status'       => 'rejected',
            'responded_at' => now(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Permintaan saldo ditolak.',
            'data'    => $fundRequest->fresh(),
        ]);
    }

    /**
     * Batalkan Permintaan Saldo Sendiri (Mobile API)
     */
    public function cancelFundRequest(Request $request, SharedBook $book, SharedBookFundRequest $fundRequest): JsonResponse
    {
        $user = $request->user();
        abort_unless($book->isMember($user), 403);

        if ($fundRequest->shared_book_id !== $book->id || $fundRequest->requester_id !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak berhak membatalkan permintaan ini.',
            ], 403);
        }

        if ($fundRequest->status !== 'pending') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Permintaan ini sudah tidak pending.',
            ], 422);
        }

        $fundRequest->update([
            'status'       => 'cancelled',
            'responded_at' => now(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Permintaan saldo dibatalkan.',
            'data'    => $fundRequest->fresh(),
        ]);
    }

    /**
     * Cek Status Asisten AI (sinkron dari Pengaturan AI Web)
     */
    public function aiStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $setting = $user->aiSetting;
        $eval = \App\Support\AiStatus::evaluate($setting);

        return response()->json([
            'status'        => 'success',
            'enabled'       => $eval['enabled'] && $eval['ready'],
            'is_configured' => $eval['enabled'],
            'ready'         => $eval['ready'],
            'ai_status'     => $eval['status'],
            'title'         => $eval['title'],
            'provider'      => $setting?->provider ?? 'openai',
            'model'         => $eval['model_label'],
            'guide_message' => $eval['message'] ?: ($eval['ready']
                ? 'Asisten AI siap membantu analisis keuangan Anda.'
                : 'Pengaturan AI belum diaktifkan di web. Silakan atur provider dan model AI di menu Pengaturan AI pada website Money Record.'),
        ]);
    }
    /**
     * Riwayat Percakapan AI
     */
    public function aiMessages(Request $request): JsonResponse
    {
        $user = $request->user();
        $messages = $user->aiChats()
            ->latest('created_at')
            ->limit(30)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($m) => [
                'id'         => $m->id,
                'role'       => $m->role,
                'content'    => strip_tags((string) $m->content),
                'created_at' => $m->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => $messages,
        ]);
    }

    /**
     * Kirim Pesan ke Asisten AI
     */
    public function aiChat(Request $request): JsonResponse
    {
        $user = $request->user();
        $setting = $user->aiSetting;

        if ($setting === null || ! $setting->enabled) {
            return response()->json([
                'status'  => 'disabled',
                'message' => 'Asisten AI belum diaktifkan di website. Silakan atur dan hubungkan API key di menu Pengaturan AI pada website Money Record.',
            ], 403);
        }

        $provider = \App\Models\AiProvider::tryFrom((string) $setting->provider) ?? \App\Models\AiProvider::OpenAI;
        if ($provider->requiresApiKey() && blank($setting->api_key)) {
            return response()->json([
                'status'  => 'missing_key',
                'message' => 'API Key AI belum diisi di website. Buka Pengaturan AI di website Money Record dan masukkan API key Anda.',
            ], 403);
        }

        if (blank($setting->model)) {
            return response()->json([
                'status'  => 'model_unavailable',
                'message' => 'Model AI belum dipilih di website. Buka Pengaturan AI di website dan pilih model yang ingin digunakan.',
            ], 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:3000'],
        ]);

        // Build messages dengan snapshot data keuangan real user
        $history = $user->aiChats()
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->reverse();

        $messages = [[
            'role'    => 'system',
            'content' => "Kamu adalah asisten keuangan pribadi di aplikasi Money Record untuk {$user->nama_lengkap}. Jawab dalam Bahasa Indonesia yang ramah, ringkas, terstruktur, dan jelas berdasarkan data keuangan real pengguna:\n" . $this->aiContext->snapshot($user),
        ]];

        foreach ($history as $turn) {
            $content = strip_tags((string) $turn->content);
            if ($content !== '') {
                $messages[] = [
                    'role'    => $turn->role === 'assistant' ? 'assistant' : 'user',
                    'content' => $content,
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $validated['message']];

        $result = $this->aiClient->chat($setting, $messages);

        if (! ($result['ok'] ?? false)) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'] ?? 'Gagal menghubungi penyedia AI.',
            ], 502);
        }

        AiChat::create([
            'user_id' => $user->id,
            'role'    => 'user',
            'content' => $validated['message'],
            'model'   => $setting->model,
        ]);

        $reply = strip_tags($result['content']);

        AiChat::create([
            'user_id' => $user->id,
            'role'    => 'assistant',
            'content' => $reply,
            'model'   => $setting->model,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => $reply,
        ]);
    }

    /**
     * Bersihkan Riwayat Chat AI
     */
    public function aiClear(Request $request): JsonResponse
    {
        $request->user()->aiChats()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Riwayat percakapan AI berhasil dibersihkan.',
        ]);
    }

    /**
     * Analisis Finansial Lengkap (Metrik, Breakdown Kategori, Tren Bulanan, Skor Kesehatan)
     */
    public function analysis(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $from = $request->filled('start_date')
            ? \Carbon\CarbonImmutable::parse($request->input('start_date'))->startOfDay()
            : now()->startOfMonth()->toImmutable();
        $to = $request->filled('end_date')
            ? \Carbon\CarbonImmutable::parse($request->input('end_date'))->endOfDay()
            : now()->endOfMonth()->toImmutable();

        $aset = $user->selectedAssets();

        $ringkasan = \App\Support\Statistik::ringkasan($user, $from, $to, $aset);
        $perKategoriExpense = \App\Support\Statistik::perKategori($user, $from, $to, $aset, Transaction::TYPE_EXPENSE);
        $perKategoriIncome = \App\Support\Statistik::perKategori($user, $from, $to, $aset, Transaction::TYPE_INCOME);

        $jumlahHari = max(1, (int) $from->startOfDay()->diffInDays($to->startOfDay()) + 1);
        $rataPerHari = $jumlahHari > 0 ? $ringkasan['expense'] / $jumlahHari : 0.0;

        // Periode sebelumnya dengan rentang hari yang sama
        $prevFrom = $from->subDays($jumlahHari);
        $prevTo = $from->subDay();
        $prevRingkasan = \App\Support\Statistik::ringkasan($user, $prevFrom, $prevTo, $aset);

        $skor = \App\Support\Statistik::skorKesehatan(
            $ringkasan['income'],
            $ringkasan['expense'],
            max(0.0, $ringkasan['net'])
        );

        // Grade dan saran kesehatan finansial
        if ($skor >= 80) {
            $scoreGrade = 'Sangat Baik';
            $scoreAdvice = 'Luar biasa! Pengelolaan keuanganmu sangat prima dan disiplin tabungan terjaga dengan baik.';
        } elseif ($skor >= 65) {
            $scoreGrade = 'Sehat';
            $scoreAdvice = 'Bagus! Kondisi keuanganmu stabil dengan arus kas positif. Terus pertahankan pola ini!';
        } elseif ($skor >= 50) {
            $scoreGrade = 'Lumayan';
            $scoreAdvice = 'Lumayan. Coba potong pengeluaran tidak wajib supaya selisih tabunganmu lebih besar.';
        } elseif ($skor >= 30) {
            $scoreGrade = 'Waspada';
            $scoreAdvice = 'Perhatian! Arus kasmu cukup ketat. Batasi pengeluaran konsumtif dan prioritaskan kebutuhan wajib.';
        } else {
            $scoreGrade = 'Kritis';
            $scoreAdvice = 'Pengeluaran melebihi pemasukan. Segera evaluasi pos pengeluaran dan hindari hutang konsumtif.';
        }

        // Rasio tabungan (%)
        $savingsRatio = $ringkasan['income'] > 0
            ? round(($ringkasan['net'] / $ringkasan['income']) * 100, 1)
            : 0.0;

        // Seluruh aset user & total saldo terkini
        $allAssets = Asset::where('user_id', $user->id)->orderBy('name')->get();
        $totalSaldoTerkini = (float) $allAssets->sum('balance');
        $positiveBalanceSum = max(0.01, (float) $allAssets->where('balance', '>', 0)->sum('balance'));

        $assetsDistribution = $allAssets->map(function ($a) use ($positiveBalanceSum) {
            $pct = $a->balance > 0 ? round(($a->balance / $positiveBalanceSum) * 100, 1) : 0.0;
            return [
                'id'         => $a->id,
                'name'       => $a->name,
                'type'       => strtoupper($a->type ?? 'CASH'),
                'balance'    => (float) $a->balance,
                'percentage' => $pct,
            ];
        })->sortByDesc('balance')->values();

        // Pengeluaran per aset di periode ini
        $expenseByAsset = Transaction::query()
            ->ownedBy($user->id)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->where('type', Transaction::TYPE_EXPENSE)
            ->whereNotNull('asset_id')
            ->with('asset:id,name')
            ->selectRaw('asset_id, SUM(amount) as total')
            ->groupBy('asset_id')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'asset_id'   => $r->asset_id,
                'name'       => $r->asset?->name ?? 'Aset Lainnya',
                'amount'     => (float) $r->total,
                'percentage' => $ringkasan['expense'] > 0 ? round(($r->total / $ringkasan['expense']) * 100, 1) : 0.0,
            ]);

        // Pemasukan per aset di periode ini
        $incomeByAsset = Transaction::query()
            ->ownedBy($user->id)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->where('type', Transaction::TYPE_INCOME)
            ->whereNotNull('asset_id')
            ->with('asset:id,name')
            ->selectRaw('asset_id, SUM(amount) as total')
            ->groupBy('asset_id')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'asset_id'   => $r->asset_id,
                'name'       => $r->asset?->name ?? 'Aset Lainnya',
                'amount'     => (float) $r->total,
                'percentage' => $ringkasan['income'] > 0 ? round(($r->total / $ringkasan['income']) * 100, 1) : 0.0,
            ]);

        // Tren 12 Bulan terakhir
        $now = \Carbon\CarbonImmutable::now();
        $start12MonthsAgo = $now->subMonths(11)->startOfMonth();

        $historyTransactions = Transaction::query()
            ->ownedBy($user->id)
            ->where('date', '>=', $start12MonthsAgo->toDateString())
            ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->get(['date', 'type', 'amount']);

        $monthlyTrends = [];
        $monthlyIncomeTrends = [];
        $monthlyExpenseTrends = [];

        for ($m = 11; $m >= 0; $m--) {
            $monthCursor = $now->subMonths($m);
            $ym = $monthCursor->format('Y-m');
            $label = $monthCursor->format('1 M Y');
            $monthlyTrends[$ym] = [
                'month'       => $label,
                'raw'         => $ym,
                'income'      => 0.0,
                'expense'     => 0.0,
                'net'         => 0.0,
            ];
        }

        foreach ($historyTransactions as $ht) {
            $ym = substr((string) $ht->date, 0, 7);
            if (isset($monthlyTrends[$ym])) {
                if ($ht->type === Transaction::TYPE_INCOME) {
                    $monthlyTrends[$ym]['income'] += (float) $ht->amount;
                } else {
                    $monthlyTrends[$ym]['expense'] += (float) $ht->amount;
                }
            }
        }

        foreach ($monthlyTrends as $ym => $val) {
            $monthlyTrends[$ym]['net'] = $val['income'] - $val['expense'];
            $monthlyIncomeTrends[] = [
                'label'  => $val['month'],
                'raw'    => $val['raw'],
                'amount' => $val['income'],
            ];
            $monthlyExpenseTrends[] = [
                'label'  => $val['month'],
                'raw'    => $val['raw'],
                'amount' => $val['expense'],
            ];
        }

        // Tren Transaksi Harian (Periode Terpilih)
        $dailyTransactions = Transaction::query()
            ->ownedBy($user->id)
            ->betweenDates($from->toDateString(), $to->toDateString())
            ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->get(['date', 'type', 'amount']);

        $dailyTrends = [];
        $curDay = $from;
        while ($curDay->lte($to)) {
            $dateStr = $curDay->toDateString();
            $dailyTrends[$dateStr] = [
                'date'           => $dateStr,
                'formatted_date' => $curDay->format('d M Y'),
                'short_date'     => $curDay->format('j M'),
                'income'         => 0.0,
                'expense'        => 0.0,
                'net'            => 0.0,
            ];
            $curDay = $curDay->addDay();
        }

        foreach ($dailyTransactions as $dt) {
            $dStr = substr((string) $dt->date, 0, 10);
            if (isset($dailyTrends[$dStr])) {
                if ($dt->type === Transaction::TYPE_INCOME) {
                    $dailyTrends[$dStr]['income'] += (float) $dt->amount;
                } else {
                    $dailyTrends[$dStr]['expense'] += (float) $dt->amount;
                }
            }
        }

        foreach ($dailyTrends as $dStr => $val) {
            $dailyTrends[$dStr]['net'] = $val['income'] - $val['expense'];
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'period' => [
                    'start' => $from->toDateString(),
                    'end'   => $to->toDateString(),
                    'days'  => $jumlahHari,
                ],
                'health_score' => [
                    'score'  => $skor,
                    'grade'  => $scoreGrade,
                    'advice' => $scoreAdvice,
                ],
                'summary' => [
                    'income'           => (float) $ringkasan['income'],
                    'previous_income'  => (float) $prevRingkasan['income'],
                    'expense'          => (float) $ringkasan['expense'],
                    'previous_expense' => (float) $prevRingkasan['expense'],
                    'net'              => (float) $ringkasan['net'],
                    'avg_daily_exp'    => (float) $rataPerHari,
                    'savings_ratio'    => (float) $savingsRatio,
                    'total_balance'    => (float) $totalSaldoTerkini,
                    'days_analyzed'    => $jumlahHari,
                ],
                'monthly_income_trends'  => $monthlyIncomeTrends,
                'monthly_expense_trends' => $monthlyExpenseTrends,
                'monthly_trends'         => array_values($monthlyTrends),
                'daily_trends'           => array_values($dailyTrends),
                'expense_by_category'    => collect($perKategoriExpense)->map(function ($k) use ($ringkasan) {
                    $catId = $k->id ?? ($k['id'] ?? '');
                    $name = $k->name ?? ($k['name'] ?? ($k['nama'] ?? 'Lainnya'));
                    $icon = $k->icon ?? ($k['icon'] ?? 'tag');
                    $color = $k->color ?? ($k['color'] ?? ($k['warna'] ?? '#f97316'));
                    $amount = (float) ($k->total ?? ($k['total'] ?? 0));
                    $pct = $ringkasan['expense'] > 0 ? round(($amount / $ringkasan['expense']) * 100, 1) : 0.0;
                    $count = (int) ($k->count ?? ($k['count'] ?? ($k['jumlah'] ?? 0)));
                    return [
                        'category_id' => (string) $catId,
                        'name'        => (string) $name,
                        'icon'        => (string) $icon,
                        'color'       => (string) $color,
                        'amount'      => $amount,
                        'percentage'  => $pct,
                        'count'       => $count,
                    ];
                })->values(),
                'income_by_category' => collect($perKategoriIncome)->map(function ($k) use ($ringkasan) {
                    $catId = $k->id ?? ($k['id'] ?? '');
                    $name = $k->name ?? ($k['name'] ?? ($k['nama'] ?? 'Lainnya'));
                    $icon = $k->icon ?? ($k['icon'] ?? 'tag');
                    $color = $k->color ?? ($k['color'] ?? ($k['warna'] ?? '#10b981'));
                    $amount = (float) ($k->total ?? ($k['total'] ?? 0));
                    $pct = $ringkasan['income'] > 0 ? round(($amount / $ringkasan['income']) * 100, 1) : 0.0;
                    $count = (int) ($k->count ?? ($k['count'] ?? ($k['jumlah'] ?? 0)));
                    return [
                        'category_id' => (string) $catId,
                        'name'        => (string) $name,
                        'icon'        => (string) $icon,
                        'color'       => (string) $color,
                        'amount'      => $amount,
                        'percentage'  => $pct,
                        'count'       => $count,
                    ];
                })->values(),
                'assets_distribution' => $assetsDistribution,
                'expense_by_asset'    => $expenseByAsset,
                'income_by_asset'     => $incomeByAsset,
            ],
        ]);
    }

    /**
     * Mengambil riwayat masukan & status dari user
     */
    public function feedbackIndex(Request $request): JsonResponse
    {
        $user = $request->user();

        $feedbacks = FeedbackReport::where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn ($fb) => [
                'id'             => $fb->id,
                'category'       => ucfirst($fb->category),
                'message'        => $fb->message,
                'screenshot_url' => $fb->screenshot_path ? asset('storage/' . $fb->screenshot_path) : null,
                'status'         => $fb->status, // new, read, done
                'reply'          => $fb->reply,
                'replied_at'     => $fb->replied_at?->format('d M Y H:i'),
                'created_at'     => $fb->created_at?->format('d M Y H:i'),
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total'     => $feedbacks->count(),
                'feedbacks' => $feedbacks,
            ],
        ]);
    }

    /**
     * Menyimpan masukan baru dari mobile
     */
    public function feedbackStore(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'category'          => ['required', 'string'],
            'message'           => ['required', 'string', 'max:5000'],
            'screenshot'        => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'screenshot_base64' => ['nullable', 'string'],
        ]);

        $category = strtolower(trim($validated['category']));
        if (!in_array($category, ['pesan', 'keluhan', 'saran', 'bug'])) {
            $category = 'pesan';
        }

        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $screenshotPath = $request->file('screenshot')->store('feedback-screenshots', 'public');
        } elseif (!empty($validated['screenshot_base64'])) {
            try {
                $rawBase64 = preg_replace('#^data:image/\w+;base64,#i', '', $validated['screenshot_base64']);
                $decoded = base64_decode($rawBase64);
                if ($decoded !== false && strlen($decoded) <= 5242880) {
                    $fileName = 'feedback-screenshots/' . \Illuminate\Support\Str::uuid() . '.jpg';
                    \Illuminate\Support\Facades\Storage::disk('public')->put($fileName, $decoded);
                    $screenshotPath = $fileName;
                }
            } catch (\Throwable $e) {
                // Ignore failure on optional screenshot
            }
        }

        $feedback = FeedbackReport::create([
            'user_id'         => $user->id,
            'category'        => $category,
            'message'         => $validated['message'],
            'screenshot_path' => $screenshotPath,
            'status'          => FeedbackReport::STATUS_NEW,
            'ip'              => $request->ip(),
            'user_agent'      => $request->userAgent() ?? 'mr-mobile',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Masukan berhasil dikirim. Terima kasih atas kontribusimu!',
            'data'    => [
                'id'       => $feedback->id,
                'category' => ucfirst($feedback->category),
                'status'   => $feedback->status,
            ],
        ], 201);
    }
        /**
     * Mengambil daftar notifikasi terpadu (Undangan Catat Bersama & Pengumuman Admin).
     */
    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();

        // Riwayat notifikasi yang telah dibaca user
        $readNotifs = UserNotificationRead::where('user_id', $user->id)
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->notification_type}_{$r->notification_id}" => true])
            ->all();

        // 1. Undangan Catat Bersama yang tertunda
        $invitations = $user->pendingSharedBookInvitations()
            ->with(['book.owner', 'inviter'])
            ->latest()
            ->get()
            ->map(function ($inv) use ($readNotifs) {
                $isRead = isset($readNotifs["invitation_{$inv->id}"]);
                return [
                    'id'               => $inv->id,
                    'type'             => 'invitation',
                    'is_read'          => $isRead,
                    'book_id'          => $inv->shared_book_id,
                    'book_name'        => $inv->book?->name ?? 'Catat Bersama',
                    'book_description' => $inv->book?->description ?? '',
                    'role'             => $inv->role,
                    'inviter_name'     => $inv->inviter?->nama_lengkap ?? $inv->inviter?->username ?? 'Rekan',
                    'inviter_username' => $inv->inviter?->username ?? '',
                    'created_at'       => $inv->created_at?->toIso8601String(),
                    'created_at_human' => $inv->created_at ? $inv->created_at->diffForHumans() : 'Baru saja',
                ];
            })->values();

        // 2. Pengumuman resmi dari Admin yang aktif
        $announcements = Announcement::query()
            ->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->latest('starts_at')
            ->take(15)
            ->get()
            ->map(function ($ann) use ($readNotifs) {
                $isRead = isset($readNotifs["announcement_{$ann->id}"]);
                return [
                    'id'               => $ann->id,
                    'type'             => 'announcement',
                    'is_read'          => $isRead,
                    'title'            => $ann->title,
                    'body'             => $ann->body,
                    'created_at'       => $ann->created_at?->toIso8601String(),
                    'created_at_human' => $ann->created_at ? $ann->created_at->diffForHumans() : 'Baru saja',
                ];
            })->values();

        $unreadInvitations = $invitations->where('is_read', false)->count();
        $unreadAnnouncements = $announcements->where('is_read', false)->count();
        $unreadCount = $unreadInvitations + $unreadAnnouncements;

        return response()->json([
            'status'              => 'success',
            'unread_count'        => $unreadCount,
            'invitations_count'   => $invitations->count(),
            'announcements_count' => $announcements->count(),
            'invitations'         => $invitations,
            'announcements'       => $announcements,
        ]);
    }

    /**
     * Tandai notifikasi tertentu sebagai sudah dibaca.
     */
    public function markNotificationRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notification_type' => ['required', 'string', 'in:invitation,announcement'],
            'notification_id'   => ['required', 'string'],
        ]);

        $user = $request->user();

        UserNotificationRead::firstOrCreate([
            'user_id'           => $user->id,
            'notification_type' => $validated['notification_type'],
            'notification_id'   => $validated['notification_id'],
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Notifikasi berhasil ditandai sudah dibaca.',
        ]);
    }

    /**
     * Tandai SEMUA notifikasi aktif sebagai sudah dibaca.
     */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $user = $request->user();

        // 1. Undangan aktif
        $pendingInvitationIds = $user->pendingSharedBookInvitations()->pluck('id');
        foreach ($pendingInvitationIds as $invId) {
            UserNotificationRead::firstOrCreate([
                'user_id'           => $user->id,
                'notification_type' => 'invitation',
                'notification_id'   => (string) $invId,
            ]);
        }

        // 2. Pengumuman aktif
        $announcementIds = Announcement::query()
            ->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->pluck('id');

        foreach ($announcementIds as $annId) {
            UserNotificationRead::firstOrCreate([
                'user_id'           => $user->id,
                'notification_type' => 'announcement',
                'notification_id'   => (string) $annId,
            ]);
        }

        return response()->json([
            'status'       => 'success',
            'message'      => 'Semua notifikasi berhasil ditandai sudah dibaca.',
            'unread_count' => 0,
        ]);
    }
}