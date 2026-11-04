<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\SharedBook;
use App\Models\SharedBookFundRequest;
use App\Models\SharedBookInvitation;
use App\Models\SharedBookMember;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\SvgChart;
use App\Support\Tanggal;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SharedBookController extends Controller
{
    /**
     * List all shared books user owns or participates in.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $books = $user->allSharedBooks()
            ->with(['owner', 'members', 'assets'])
            ->withCount(['transactions', 'members'])
            ->get();

        $pendingInvitations = $user->pendingSharedBookInvitations()->whereHas('book')->with(['book.owner', 'inviter'])->latest()->get();

        return view('pages.shared.index', [
            'books' => $books,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

    /**
     * Create a new shared book with unlimited members found by username.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:30'],
            'members' => ['nullable', 'string'], // Comma-separated or space-separated usernames
        ]);

        $user = $request->user();

        $book = SharedBook::create([
            'owner_id' => $user->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? 'fa-solid fa-users-rectangle',
            'color' => $data['color'] ?? '#f97316',
        ]);

        // Add owner as a member
        SharedBookMember::firstOrCreate([
            'shared_book_id' => $book->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        // Kirim undangan ke anggota yang dicantumkan
        if (!empty($data['members'])) {
            $usernames = array_filter(array_map('trim', preg_split('/[\s,]+/', $data['members'])));
            $foundUsers = User::whereIn('username', $usernames)->where('id', '!=', $user->id)->get();
            foreach ($foundUsers as $memberUser) {
                SharedBookInvitation::create([
                    'shared_book_id' => $book->id,
                    'inviter_id'     => $user->id,
                    'invitee_id'     => $memberUser->id,
                    'status'         => 'pending',
                    'role'           => 'member',
                ]);
            }
        }

        // Create default asset for this shared book
        Asset::create([
            'user_id' => $user->id,
            'shared_book_id' => $book->id,
            'name' => 'Kas Bersama',
            'type' => 'cash',
            'balance' => 0,
            'display_order' => 1,
        ]);

        // Create default categories for this shared book
        $defaultCategories = [
            ['name' => 'Kas / Iuran Anggota', 'type' => 'income'],
            ['name' => 'Operasional & Konsumsi', 'type' => 'expense'],
            ['name' => 'Belanja Bersama', 'type' => 'expense'],
            ['name' => 'Transportasi & Logistik', 'type' => 'expense'],
        ];
        foreach ($defaultCategories as $i => $cat) {
            Category::create([
                'user_id' => $user->id,
                'shared_book_id' => $book->id,
                'name' => $cat['name'],
                'type' => $cat['type'],
                'display_order' => $i + 1,
            ]);
        }

        return redirect()->route('shared.show', $book->id)
            ->with('success', 'Catat Bersama "' . $book->name . '" berhasil dibuat!');
    }

    /**
     * Search users by username (for inviting members).
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (strlen($q) < 1) {
            return response()->json([]);
        }

        $currentUserId = $request->user()?->id;
        $users = User::query()
            ->where('id', '!=', $currentUserId)
            ->where(function ($query) use ($q) {
                $query->where('username', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%");
            })
            ->limit(10)
            ->get(['id', 'username', 'nama_lengkap']);

        return response()->json($users);
    }

    /**
     * Shared book dashboard (Home).
     */
    public function show(SharedBook $book, Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403, 'Kamu bukan anggota dari Catatan Bersama ini.');
        }

        // Date range
        [$dari, $sampai, $labelPeriode] = $this->resolveDateRange($request);

        $assets = $book->assets()->orderBy('display_order')->get();
        $totalSaldo = (float) $assets->sum('balance');

        // Aggregates for transactions in this shared book
        $trxQuery = $book->transactions()
            ->whereBetween('date', [$dari->toDateString(), $sampai->toDateString()]);

        $income = (float) (clone $trxQuery)->where('type', 'income')->sum('amount');
        $expense = (float) (clone $trxQuery)->where('type', 'expense')->sum('amount');
        $net = $income - $expense;

        // Daily trend
        $dailyRows = (clone $trxQuery)
            ->selectRaw('transactions.date as date, transactions.type as type, SUM(transactions.amount) as total')
            ->groupBy('transactions.date', 'transactions.type')
            ->get();

        $dailyIncome = [];
        $dailyExpense = [];
        foreach ($dailyRows as $row) {
            $key = substr((string) $row->date, 0, 10);
            if ($row->type === 'income') {
                $dailyIncome[$key] = (float) $row->total;
            } else {
                $dailyExpense[$key] = (float) $row->total;
            }
        }

        $daysCount = $dari->diffInDays($sampai) + 1;
        $chartArusKas = [];
        $sparklineIncome = [];
        $sparklineExpense = [];
        $sparklineNet = [];
        $sparklineSaldo = [];
        $runningSaldo = $totalSaldo;
        $cumNet = 0.0;

        for ($i = 0; $i < min(31, $daysCount); $i++) {
            $curDate = $dari->copy()->addDays($i)->toDateString();
            $inc = (float) ($dailyIncome[$curDate] ?? 0);
            $exp = (float) ($dailyExpense[$curDate] ?? 0);
            $diff = $inc - $exp;
            $cumNet += $diff;

            $chartArusKas[] = [
                'label' => Tanggal::pendek($dari->copy()->addDays($i)),
                'value' => $exp > 0 ? (int) $exp : ((int) $inc),
                'income' => (int) $inc,
                'expense' => (int) $exp,
            ];
            $sparklineIncome[] = $inc;
            $sparklineExpense[] = $exp;
            $sparklineNet[] = $diff;
            $sparklineSaldo[] = max(0.0, $runningSaldo - ($income - $expense) + $cumNet);
        }

        // Category breakdown
        $perKategori = $book->transactions()
            ->whereBetween('transactions.date', [$dari->toDateString(), $sampai->toDateString()])
            ->where('transactions.type', 'expense')
            ->whereNotNull('transactions.category_id')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw('categories.name as name, SUM(transactions.amount) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get();

        $transaksiTerbaru = $book->transactions()
            ->with(['user', 'category', 'asset'])
            ->latest('date')
            ->latest('created_at')
            ->limit(8)
            ->get();

        $personalAssets = Asset::query()
            ->where('user_id', $user->id)
            ->whereNull('shared_book_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $incomingFundRequests = SharedBookFundRequest::query()
            ->where('shared_book_id', $book->id)
            ->where('target_user_id', $user->id)
            ->where('status', 'pending')
            ->with('requester')
            ->latest()
            ->get();

        $outgoingFundRequests = SharedBookFundRequest::query()
            ->where('shared_book_id', $book->id)
            ->where('requester_id', $user->id)
            ->where('status', 'pending')
            ->with('targetUser')
            ->latest()
            ->get();

        $otherMembers = $book->members()->where('users.id', '!=', $user->id)->get();
        if ($book->owner_id !== $user->id && $book->owner) {
            if (!$otherMembers->contains('id', $book->owner_id)) {
                $otherMembers->push($book->owner);
            }
        }
        $existingMemberIds = $otherMembers->pluck('id')->push($user->id)->all();
        $otherUsers = User::query()
            ->whereNotIn('id', $existingMemberIds)
            ->orderBy('nama_lengkap')
            ->orderBy('username')
            ->limit(50)
            ->get();

        return view('pages.shared.show', [
            'book' => $book,
            'dari' => $dari,
            'sampai' => $sampai,
            'labelPeriode' => $labelPeriode,
            'totalSaldo' => $totalSaldo,
            'assets' => $assets,
            'personalAssets' => $personalAssets,
            'incomingFundRequests' => $incomingFundRequests,
            'outgoingFundRequests' => $outgoingFundRequests,
            'otherMembers' => $otherMembers,
            'otherUsers' => $otherUsers,
            'income' => $income,
            'expense' => $expense,
            'net' => $net,
            'sparklines' => [
                'saldo' => $sparklineSaldo,
                'income' => $sparklineIncome,
                'expense' => $sparklineExpense,
                'net' => $sparklineNet,
            ],
            'chartArusKas' => $chartArusKas,
            'perKategori' => $perKategori,
            'transaksiTerbaru' => $transaksiTerbaru,
            'categories' => $book->categories()->orderBy('name')->get(),
            'chartType' => $request->query('chart', 'bar'),
        ]);
    }

    /**
     * Shared book transactions list.
     */
    public function transactions(SharedBook $book, Request $request): View
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403);
        }

        [$dari, $sampai, $labelPeriode] = $this->resolveDateRange($request);

        $query = $book->transactions()
            ->with(['user', 'category', 'asset'])
            ->whereBetween('date', [$dari->toDateString(), $sampai->toDateString()]);

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }

        $transaksi = $query->latest('date')->latest('created_at')->paginate(20)->withQueryString();
        $categories = $book->categories()->orderBy('name')->get();
        $assets = $book->assets()->orderBy('name')->get();
        $personalAssets = Asset::query()
            ->where('user_id', $user->id)
            ->whereNull('shared_book_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $incomingFundRequests = SharedBookFundRequest::query()
            ->where('shared_book_id', $book->id)
            ->where('target_user_id', $user->id)
            ->where('status', 'pending')
            ->with('requester')
            ->latest()
            ->get();

        $outgoingFundRequests = SharedBookFundRequest::query()
            ->where('shared_book_id', $book->id)
            ->where('requester_id', $user->id)
            ->where('status', 'pending')
            ->with('targetUser')
            ->latest()
            ->get();

        $otherMembers = $book->members()->where('users.id', '!=', $user->id)->get();
        if ($book->owner_id !== $user->id && $book->owner) {
            if (!$otherMembers->contains('id', $book->owner_id)) {
                $otherMembers->push($book->owner);
            }
        }
        $existingMemberIds = $otherMembers->pluck('id')->push($user->id)->all();
        $otherUsers = User::query()
            ->whereNotIn('id', $existingMemberIds)
            ->orderBy('nama_lengkap')
            ->orderBy('username')
            ->limit(50)
            ->get();

        return view('pages.shared.transactions', [
            'book' => $book,
            'transaksi' => $transaksi,
            'categories' => $categories,
            'assets' => $assets,
            'personalAssets' => $personalAssets,
            'incomingFundRequests' => $incomingFundRequests,
            'outgoingFundRequests' => $outgoingFundRequests,
            'otherMembers' => $otherMembers,
            'otherUsers' => $otherUsers,
            'dari' => $dari,
            'sampai' => $sampai,
            'labelPeriode' => $labelPeriode,
        ]);
    }

    /**
     * Store transaction in shared book.
     */
    public function storeTransaction(SharedBook $book, Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403);
        }

        // Clean amount if user typed Rp 50.000 or 50,000
        if ($request->has('amount')) {
            $rawAmount = (string) $request->input('amount');
            $cleanAmount = preg_replace('/[^\d.,]/', '', $rawAmount);
            if (str_contains($cleanAmount, '.') && str_contains($cleanAmount, ',')) {
                $cleanAmount = str_replace('.', '', $cleanAmount);
                $cleanAmount = str_replace(',', '.', $cleanAmount);
            } elseif (str_contains($cleanAmount, '.') && !str_contains($cleanAmount, ',')) {
                if (preg_match('/\.\d{3}$/', $cleanAmount)) {
                    $cleanAmount = str_replace('.', '', $cleanAmount);
                }
            } elseif (str_contains($cleanAmount, ',')) {
                $cleanAmount = str_replace(',', '.', $cleanAmount);
            }
            $request->merge(['amount' => $cleanAmount]);
        }

        $type = $request->input('type', 'expense');

        // PENGELUARAN: Sourced ONLY from shared book asset (Kas Bersama)
        if ($type === 'expense') {
            $data = $request->validate([
                'type'        => ['required', 'in:expense'],
                'amount'      => ['required', 'numeric', 'min:1'],
                'date'        => ['required', 'date'],
                'asset_id'    => ['required', 'string'],
                'category_id' => ['nullable', 'string'],
                'description' => ['nullable', 'string', 'max:255'],
                'notes'       => ['nullable', 'string', 'max:1000'],
            ]);

            $rawAssetId = (string) $data['asset_id'];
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

            $categoryId = null;
            if (!empty($data['category_id'])) {
                $cat = $book->categories()->find($data['category_id']);
                $categoryId = $cat?->id;
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($user, $book, $data, $sharedAsset, $categoryId) {
                // 1. Kurangi saldo kas bersama saja (TIDAK menyentuh aset pribadi)
                $sharedAsset->decrement('balance', $data['amount']);

                // 2. Buat transaksi pengeluaran di catatan bersama
                Transaction::create([
                    'user_id'        => $user->id,
                    'shared_book_id' => $book->id,
                    'type'           => 'expense',
                    'amount'         => $data['amount'],
                    'date'           => $data['date'],
                    'asset_id'       => $sharedAsset->id,
                    'category_id'    => $categoryId,
                    'description'    => $data['description'] ?? null,
                    'notes'          => $data['notes'] ?? null,
                ]);
            });

            return back()->with('success', 'Pengeluaran bersama berhasil dicatat!');
        }

        // PEMASUKAN: Ambil dari aset pribadi ATAU request dari saldo anggota lain
        $incomeMode = $request->input('income_mode', 'personal');

        if ($incomeMode === 'request' || $request->filled('target_user_id')) {
            $data = $request->validate([
                'amount'         => ['required', 'numeric', 'min:1'],
                'target_user_id' => ['required', 'string'],
                'description'    => ['nullable', 'string', 'max:255'],
            ]);

            $targetUser = User::find($data['target_user_id']);
            if (!$targetUser) {
                return back()->with('error', 'Pengguna yang dipilih tidak ditemukan.');
            }
            if ($targetUser->id === $user->id) {
                return back()->with('error', 'Tidak dapat meminta saldo ke akun sendiri.');
            }

            if (!$book->hasMember($targetUser)) {
                SharedBookMember::firstOrCreate([
                    'shared_book_id' => $book->id,
                    'user_id'        => $targetUser->id,
                ], [
                    'role' => 'member',
                ]);
            }

            SharedBookFundRequest::create([
                'shared_book_id' => $book->id,
                'requester_id'   => $user->id,
                'target_user_id' => $targetUser->id,
                'amount'         => $data['amount'],
                'description'    => $data['description'] ?? null,
                'status'         => 'pending',
            ]);

            return back()->with('success', 'Permintaan saldo sebesar ' . Money::rupiah($data['amount']) . ' berhasil dikirim ke ' . ($targetUser->nama_lengkap ?: $targetUser->username) . '. Menunggu persetujuan!');
        }

        // Pemasukan dari Aset Pribadi sendiri
        $data = $request->validate([
            'amount'          => ['required', 'numeric', 'min:1'],
            'date'            => ['required', 'date'],
            'asset_id'        => ['required', 'string'], // Aset pribadi sumber
            'shared_asset_id' => ['nullable', 'string'], // Kas bersama penerima
            'category_id'     => ['nullable', 'string'],
            'description'     => ['nullable', 'string', 'max:255'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ]);

        $rawAssetId = (string) $data['asset_id'];
        $cleanAssetId = str_starts_with($rawAssetId, 'personal:') ? substr($rawAssetId, 9) : $rawAssetId;

        $personalAsset = Asset::query()
            ->where('user_id', $user->id)
            ->whereNull('shared_book_id')
            ->find($cleanAssetId);

        if (!$personalAsset) {
            return back()->with('error', 'Aset pribadi sumber tidak ditemukan.');
        }

        $sharedAsset = null;
        if (!empty($data['shared_asset_id'])) {
            $sharedAsset = $book->assets()->find($data['shared_asset_id']);
        }
        if (!$sharedAsset) {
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
        }

        $categoryId = null;
        if (!empty($data['category_id'])) {
            $cat = $book->categories()->find($data['category_id']);
            $categoryId = $cat?->id;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $book, $data, $sharedAsset, $personalAsset, $categoryId) {
            // 1. Kurangi saldo aset pribadi
            $personalAsset->decrement('balance', $data['amount']);

            // 2. Kategori pengeluaran pribadi: Catat Bersama
            $personalCat = Category::firstOrCreate([
                'user_id' => $user->id,
                'name'    => 'Catat Bersama',
                'type'    => 'expense',
            ], [
                'icon'  => 'fa-solid fa-users',
                'color' => '#f97316',
            ]);

            // 3. Catat transaksi pengeluaran di catatan pribadi
            Transaction::create([
                'user_id'        => $user->id,
                'shared_book_id' => null,
                'type'           => 'expense',
                'amount'         => $data['amount'],
                'date'           => $data['date'],
                'asset_id'       => $personalAsset->id,
                'category_id'    => $personalCat->id,
                'description'    => "[Catat Bersama - {$book->name}] " . ($data['description'] ?: 'Setoran kas bersama'),
                'notes'          => $data['notes'] ?? null,
            ]);

            // 4. Tambah saldo kas bersama
            $sharedAsset->increment('balance', $data['amount']);

            // 5. Catat transaksi pemasukan di catatan bersama
            Transaction::create([
                'user_id'        => $user->id,
                'shared_book_id' => $book->id,
                'type'           => 'income',
                'amount'         => $data['amount'],
                'date'           => $data['date'],
                'asset_id'       => $sharedAsset->id,
                'category_id'    => $categoryId,
                'description'    => $data['description'] ?: ('Setoran kas dari ' . ($user->nama_lengkap ?: $user->username)),
                'notes'          => $data['notes'] ?? null,
            ]);
        });

        return back()->with('success', 'Setoran ke kas bersama berhasil dicatat!');
    }

    /**
     * Simpan permintaan saldo ke anggota lain.
     */
    public function storeFundRequest(SharedBook $book, Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($book->hasMember($user), 403);

        if ($request->has('amount')) {
            $rawAmount = (string) $request->input('amount');
            $cleanAmount = preg_replace('/[^\d.,]/', '', $rawAmount);
            if (str_contains($cleanAmount, '.') && str_contains($cleanAmount, ',')) {
                $cleanAmount = str_replace('.', '', $cleanAmount);
                $cleanAmount = str_replace(',', '.', $cleanAmount);
            } elseif (str_contains($cleanAmount, '.') && !str_contains($cleanAmount, ',')) {
                if (preg_match('/\.\d{3}$/', $cleanAmount)) {
                    $cleanAmount = str_replace('.', '', $cleanAmount);
                }
            } elseif (str_contains($cleanAmount, ',')) {
                $cleanAmount = str_replace(',', '.', $cleanAmount);
            }
            $request->merge(['amount' => $cleanAmount]);
        }

        $data = $request->validate([
            'target_user_id' => ['required', 'string'],
            'amount'         => ['required', 'numeric', 'min:1'],
            'description'    => ['nullable', 'string', 'max:255'],
        ]);

        $targetUser = User::find($data['target_user_id']);
        if (!$targetUser) {
            return back()->with('error', 'Pengguna yang dipilih tidak ditemukan.');
        }
        if ($targetUser->id === $user->id) {
            return back()->with('error', 'Tidak dapat meminta saldo ke diri sendiri.');
        }

        if (!$book->hasMember($targetUser)) {
            SharedBookMember::firstOrCreate([
                'shared_book_id' => $book->id,
                'user_id'        => $targetUser->id,
            ], [
                'role' => 'member',
            ]);
        }

        SharedBookFundRequest::create([
            'shared_book_id' => $book->id,
            'requester_id'   => $user->id,
            'target_user_id' => $targetUser->id,
            'amount'         => $data['amount'],
            'description'    => $data['description'] ?? null,
            'status'         => 'pending',
        ]);

        return back()->with('success', 'Permintaan saldo berhasil dikirim ke ' . ($targetUser->nama_lengkap ?: $targetUser->username) . '!');
    }

    /**
     * Setujui permintaan saldo (potong saldo pribadi anggota yang di-request).
     */
    public function acceptFundRequest(SharedBook $book, SharedBookFundRequest $fundRequest, Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($book->hasMember($user), 403);

        if ($fundRequest->shared_book_id !== $book->id || $fundRequest->target_user_id !== $user->id) {
            abort(403, 'Anda tidak berhak menyetujui permintaan ini.');
        }

        if ($fundRequest->status !== 'pending') {
            return back()->with('error', 'Permintaan ini sudah tidak pending.');
        }

        $data = $request->validate([
            'asset_id' => ['required', 'string'],
        ]);

        $rawAssetId = (string) $data['asset_id'];
        $cleanAssetId = str_starts_with($rawAssetId, 'personal:') ? substr($rawAssetId, 9) : $rawAssetId;

        $personalAsset = Asset::query()
            ->where('user_id', $user->id)
            ->whereNull('shared_book_id')
            ->find($cleanAssetId);

        if (!$personalAsset) {
            return back()->with('error', 'Aset pribadi untuk pembayaran tidak ditemukan.');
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
            $amount = $fundRequest->amount;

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

        return back()->with('success', 'Permintaan saldo berhasil disetujui dan saldo Anda telah disetorkan!');
    }

    /**
     * Tolak permintaan saldo.
     */
    public function rejectFundRequest(SharedBook $book, SharedBookFundRequest $fundRequest, Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($book->hasMember($user), 403);

        if ($fundRequest->shared_book_id !== $book->id || $fundRequest->target_user_id !== $user->id) {
            abort(403);
        }

        if ($fundRequest->status !== 'pending') {
            return back()->with('error', 'Permintaan ini sudah tidak pending.');
        }

        $fundRequest->update([
            'status'       => 'rejected',
            'responded_at' => now(),
        ]);

        return back()->with('success', 'Permintaan saldo ditolak.');
    }

    /**
     * Batalkan permintaan saldo yang dibuat sendiri.
     */
    public function cancelFundRequest(SharedBook $book, SharedBookFundRequest $fundRequest, Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($book->hasMember($user), 403);

        if ($fundRequest->shared_book_id !== $book->id || $fundRequest->requester_id !== $user->id) {
            abort(403);
        }

        if ($fundRequest->status !== 'pending') {
            return back()->with('error', 'Permintaan ini sudah tidak pending.');
        }

        $fundRequest->update([
            'status'       => 'cancelled',
            'responded_at' => now(),
        ]);

        return back()->with('success', 'Permintaan saldo berhasil dibatalkan.');
    }

    /**
     * Shared book assets list.
     */
    public function assets(SharedBook $book, Request $request): View
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403);
        }

        $assets = $book->assets()->withCount('transactions')->orderBy('display_order')->get();
        $totalSaldo = (float) $assets->sum('balance');

        return view('pages.shared.assets', [
            'book' => $book,
            'assets' => $assets,
            'totalSaldo' => $totalSaldo,
            'viewMode' => $request->query('view', 'grid'),
        ]);
    }

    /**
     * Store new asset for shared book.
     */
    public function storeAsset(SharedBook $book, Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,bank,investment,other'],
            'balance' => ['required', 'numeric'],
        ]);

        Asset::create([
            'user_id' => $user->id,
            'shared_book_id' => $book->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'balance' => $data['balance'],
            'display_order' => $book->assets()->count() + 1,
        ]);

        return back()->with('success', 'Aset bersama "' . $data['name'] . '" berhasil ditambahkan!');
    }

    /**
     * Shared book analysis.
     */
    public function analysis(SharedBook $book, Request $request): View
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403);
        }

        [$dari, $sampai, $labelPeriode] = $this->resolveDateRange($request);

        $income = (float) $book->transactions()
            ->whereBetween('date', [$dari->toDateString(), $sampai->toDateString()])
            ->where('type', 'income')
            ->sum('amount');

        $expense = (float) $book->transactions()
            ->whereBetween('date', [$dari->toDateString(), $sampai->toDateString()])
            ->where('type', 'expense')
            ->sum('amount');

        $net = $income - $expense;

        $perKategori = $book->transactions()
            ->whereBetween('transactions.date', [$dari->toDateString(), $sampai->toDateString()])
            ->where('transactions.type', 'expense')
            ->whereNotNull('transactions.category_id')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw('categories.name as name, SUM(transactions.amount) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get();

        $chartType = $request->query('chart', 'bar');

        return view('pages.shared.analysis', [
            'book' => $book,
            'dari' => $dari,
            'sampai' => $sampai,
            'labelPeriode' => $labelPeriode,
            'income' => $income,
            'expense' => $expense,
            'net' => $net,
            'perKategori' => $perKategori,
            'chartType' => $chartType,
        ]);
    }

    /**
     * Shared book members management.
     */
    public function members(SharedBook $book, Request $request): View
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403);
        }

        $members = $book->members()->withPivot('role', 'created_at')->get();

        $pendingInvitations = $book->invitations()->where('status', 'pending')->with('invitee')->latest()->get();

        return view('pages.shared.members', [
            'book' => $book,
            'members' => $members,
            'pendingInvitations' => $pendingInvitations,
            'isOwner' => $book->owner_id === $user->id,
        ]);
    }

    /**
     * Add member by username.
     */
    public function addMember(SharedBook $book, Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$book->hasMember($user)) {
            abort(403);
        }

        $data = $request->validate([
            'username' => ['required', 'string'],
        ]);

        $targetUser = User::where('username', trim($data['username']))->first();
        if (!$targetUser) {
            return back()->with('error', 'Pengguna dengan username "' . $data['username'] . '" tidak ditemukan.');
        }

        if ($book->hasMember($targetUser)) {
            return back()->with('warning', 'Pengguna "' . $targetUser->username . '" sudah menjadi anggota.');
        }

        SharedBookMember::create([
            'shared_book_id' => $book->id,
            'user_id' => $targetUser->id,
            'role' => 'member',
        ]);

        return back()->with('success', 'Anggota "' . $targetUser->username . '" berhasil ditambahkan ke Catatan Bersama!');
    }

    /**
     * Remove a member from shared book.
     */
    public function removeMember(SharedBook $book, User $member, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($book->owner_id !== $user->id && $user->id !== $member->id) {
            abort(403, 'Hanya pemilik yang dapat mengeluarkan anggota.');
        }

        if ($book->owner_id === $member->id) {
            return back()->with('error', 'Pemilik tidak dapat dikeluarkan dari Catatan Bersama.');
        }

        SharedBookMember::where('shared_book_id', $book->id)
            ->where('user_id', $member->id)
            ->delete();

        return back()->with('success', 'Anggota berhasil dikeluarkan.');
    }

    /**
     * Setujui / terima undangan Catatan Bersama.
     */
    public function acceptInvitation(SharedBookInvitation $invitation, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($invitation->invitee_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses undangan ini.');
        }

        if ($invitation->status !== 'pending') {
            return back()->with('info', 'Undangan ini sudah pernah ditanggapi sebelumnya.');
        }

        $book = $invitation->book;
        if (!$book) {
            $invitation->delete();
            return back()->with('error', 'Catatan bersama ini sudah tidak tersedia atau telah dihapus.');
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

        return redirect()->route('shared.show', $book->id)
            ->with('success', 'Selamat! Anda telah bergabung ke Catatan Bersama "' . $book->name . '".');
    }

    /**
     * Tolak undangan Catatan Bersama.
     */
    public function rejectInvitation(SharedBookInvitation $invitation, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($invitation->invitee_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses undangan ini.');
        }

        if ($invitation->status !== 'pending') {
            return back()->with('info', 'Undangan ini sudah pernah ditanggapi sebelumnya.');
        }

        $invitation->update(['status' => 'rejected']);

        return back()->with('success', 'Undangan bergabung ke Catatan Bersama telah ditolak.');
    }

    /**
     * Halaman Pengaturan Catatan Bersama.
     */
    public function settings(SharedBook $book, Request $request): View
    {
        $user = $request->user();
        abort_unless($book->hasMember($user), 403);

        return view('pages.shared.settings', [
            'book'    => $book,
            'isOwner' => $book->owner_id === $user->id,
        ]);
    }

    /**
     * Perbarui Pengaturan Catatan Bersama (Nama, Deskripsi, Ikon, Warna).
     */
    public function updateSettings(SharedBook $book, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($book->owner_id !== $user->id) {
            abort(403, 'Hanya pemilik yang dapat mengubah pengaturan Catatan Bersama.');
        }

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon'        => ['nullable', 'string', 'max:80'],
            'color'       => ['nullable', 'string', 'max:30'],
        ]);

        $book->update([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'icon'        => $data['icon'] ?? $book->icon,
            'color'       => $data['color'] ?? $book->color,
        ]);

        return back()->with('success', 'Pengaturan Catatan Bersama "' . $book->name . '" berhasil diperbarui!');
    }

    /**
     * Hapus Catatan Bersama secara permanen (Danger Zone).
     */
    public function destroy(SharedBook $book, Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($book->owner_id !== $user->id) {
            abort(403, 'Hanya pemilik yang dapat menghapus Catatan Bersama.');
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

        return redirect()->route('shared.index')
            ->with('success', 'Catatan Bersama "' . $bookName . '" beserta seluruh riwayat transaksi & aset di dalamnya berhasil dihapus secara permanen.');
    }

    /**
     * Keluar dari Catatan Bersama (untuk anggota non-owner).
     */
    public function leave(SharedBook $book, Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($book->hasMember($user), 403);

        if ($book->owner_id === $user->id) {
            return back()->with('error', 'Pemilik tidak dapat keluar. Anda dapat menghapus buku ini di bagian Danger Zone jika sudah tidak digunakan.');
        }

        SharedBookMember::where('shared_book_id', $book->id)
            ->where('user_id', $user->id)
            ->delete();

        return redirect()->route('shared.index')
            ->with('success', 'Anda telah keluar dari Catatan Bersama "' . $book->name . '".');
    }

    /**
     * Resolve date range from request (custom from/to or default current month).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}
     */
    private function resolveDateRange(Request $request): array
    {
        $fromReq = $request->query('from');
        $toReq = $request->query('to');

        if (is_string($fromReq) && is_string($toReq) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromReq) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toReq)) {
            $dari = CarbonImmutable::parse($fromReq)->startOfDay();
            $sampai = CarbonImmutable::parse($toReq)->endOfDay();
            $label = Tanggal::pendek($dari) . ' – ' . Tanggal::pendek($sampai);
            return [$dari, $sampai, $label];
        }

        $bulan = CarbonImmutable::now()->startOfMonth();
        $dari = $bulan->startOfMonth();
        $sampai = $bulan->endOfMonth();
        $label = Tanggal::bulan($bulan);

        return [$dari, $sampai, $label];
    }
}
