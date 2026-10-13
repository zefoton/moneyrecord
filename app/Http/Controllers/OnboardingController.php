<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\CategoryTemplates;
use App\Support\SetupProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The setup wizard a brand-new regular account walks through once.
 *
 * Order is not arbitrary: an asset is where money sits, categories are what a
 * transaction is labelled with, and only then does recording a first
 * transaction mean anything. Every screen therefore checks that the previous
 * step is actually done and bounces backwards rather than rendering a form
 * that cannot work.
 *
 * Asset and category writes mirror the normal controllers (an opening balance
 * seeds the asset directly; a transaction goes through TransactionService so
 * balances stay in integer cents inside one transaction).
 */
class OnboardingController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    /** Landing point: send the account to whatever it still has to do. */
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route(SetupProgress::firstIncompleteStep($request->user()));
    }

    // ------------------------------------------------------------ step 1: asset

    public function asset(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (SetupProgress::hasAsset($user)) {
            return redirect()->route('setup.categories');
        }

        return view('setup.asset', [
            'progress'  => SetupProgress::summary($user),
            'jenisAset' => AssetType::cases(),
        ]);
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'balance' => ['nullable', 'numeric'],
            'type'    => ['required', Rule::in(AssetType::values())],
        ], [], [
            'balance' => 'saldo awal',
            'type'    => 'jenis',
        ]);

        Asset::create([
            'user_id'       => $user->id,
            'name'          => $data['name'],
            // Opening balance seeds the asset rather than being a transaction.
            'balance'       => \App\Support\Money::parse($data['balance'] ?? 0),
            'type'          => $data['type'],
            'display_order' => (int) $user->assets()->max('display_order') + 1,
        ]);

        // Select it straight away so the dashboard is not empty afterwards.
        $request->session()->put('selected_assets', [$user->assets()->latest()->first()?->id]);

        return redirect()->route('setup.categories')
            ->with('success', 'Aset pertama kamu sudah dibuat.');
    }

    // -------------------------------------------------------- step 2: categories

    public function categories(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Cannot classify anything before there is somewhere to put it.
        if (! SetupProgress::hasAsset($user)) {
            return redirect()->route('setup.asset');
        }

        if (SetupProgress::hasBaseCategories($user)) {
            return redirect()->route('setup.transaction');
        }

        return view('setup.categories', [
            'progress'   => SetupProgress::summary($user),
            'sudahAda'   => $user->categories()
                ->whereIn('type', ['income', 'expense'])
                ->pluck('type')
                ->unique(),
            'saran'      => $this->prefillSuggestions($user),
        ]);
    }

    /**
     * Pre-fill the wizard rows from the user's own seeded categories. A fresh
     * account carries the Modul 3 defaults, so the form is already usable —
     * continuing simply no-ops on the existing names.
     *
     * @return array{income: list<string>, expense: list<string>}
     */
    private function prefillSuggestions(User $user): array
    {
        $found = [
            'income'  => $user->categories()->where('type', 'income')->orderBy('display_order')->pluck('name')->all(),
            'expense' => $user->categories()->where('type', 'expense')->orderBy('display_order')->pluck('name')->all(),
        ];

        // Brand-new-ish accounts that somehow skipped seeding fall back to the
        // template names so the wizard still teaches one row per suggestion.
        foreach (['income', 'expense'] as $type) {
            if (count($found[$type]) === 0) {
                $found[$type] = array_column(CategoryTemplates::byType($type), 'name');
            }
        }

        return $found;
    }

    public function storeCategories(Request $request): RedirectResponse
    {
        $user = $request->user();

        // The form pre-fills suggestions the user may clear out, so empty rows
        // are dropped before validating. Validating first would reject the
        // blank inputs the form explicitly invites people to empty.
        $input = $request->input();

        foreach (['income', 'expense'] as $type) {
            $rows = is_array($input[$type] ?? null) ? $input[$type] : [];
            $kept = [];

            foreach ($rows as $row) {
                if (is_string($row) && trim($row) !== '') {
                    $kept[] = trim($row);
                }
            }

            $input[$type] = array_values(array_unique($kept));
        }

        $request->merge($input);

        $data = $request->validate([
            'income'   => ['required', 'array', 'min:1'],
            'income.*' => ['string', 'max:60'],
            'expense'  => ['required', 'array', 'min:1'],
            'expense.*' => ['string', 'max:60'],
        ], [
            'income.required'  => 'Isi minimal satu kategori pemasukan.',
            'expense.required' => 'Isi minimal satu kategori pengeluaran.',
            'income.min'       => 'Isi minimal satu kategori pemasukan.',
            'expense.min'      => 'Isi minimal satu kategori pengeluaran.',
        ], [
            'income'   => 'kategori pemasukan',
            'income.*' => 'kategori pemasukan',
            'expense'  => 'kategori pengeluaran',
            'expense.*' => 'kategori pengeluaran',
        ]);

        $created = DB::transaction(function () use ($user, $data) {
            $made = [];

            foreach (['income', 'expense'] as $type) {
                foreach ($data[$type] as $name) {
                    // An account may already have some categories if it came
                    // here from a partial attempt; do not create duplicates.
                    $exists = Category::query()
                        ->where('user_id', $user->id)
                        ->where('name', $name)
                        ->where('type', $type)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $palette = CategoryTemplates::paletteAt($type, Category::query()->where('user_id', $user->id)->where('type', $type)->count());

                    Category::create([
                        'user_id'       => $user->id,
                        'name'          => $name,
                        'type'          => $type,
                        'icon'          => $palette['icon'],
                        'color'         => $palette['color'],
                        'display_order' => (new Category)->nextDisplayOrder($user->id, $type),
                    ]);

                    $made[] = $name;
                }
            }

            return $made;
        });

        return redirect()->route('setup.transaction')
            ->with('success', $created === []
                ? 'Kategori default sudah siap. Lanjut!'
                : count($created).' kategori dibuat.');
    }

    // ------------------------------------------------------ step 3: transaction

    public function transaction(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! SetupProgress::hasAsset($user)) {
            return redirect()->route('setup.asset');
        }

        if (! SetupProgress::hasBaseCategories($user)) {
            return redirect()->route('setup.categories');
        }

        return view('setup.transaction', [
            'progress' => SetupProgress::summary($user),
            'aset'     => $user->assets()->get(),
            'income'   => $user->categories()->where('type', 'income')->get(),
            'expense'  => $user->categories()->where('type', 'expense')->get(),
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'type'        => ['required', Rule::in([Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])],
            'amount'      => ['required', 'numeric', 'gt:0'],
            'date'        => ['required', 'date'],
            'category_id' => ['required', 'uuid'],
            'asset_id'    => ['required', 'uuid'],
            'description' => ['nullable', 'string', 'max:120'],
        ], [], [
            'amount'      => 'nominal',
            'category_id' => 'kategori',
            'asset_id'    => 'aset',
        ]);

        $category = Category::query()
            ->where('user_id', $user->id)
            ->where('id', $data['category_id'])
            ->firstOrFail();

        // A mismatch here would silently file income under an expense category.
        if ($category->type !== $data['type']) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori itu tidak cocok dengan jenis transaksinya.',
            ]);
        }

        $asset = Asset::query()
            ->where('user_id', $user->id)
            ->where('id', $data['asset_id'])
            ->firstOrFail();

        $this->transactions->create($user, [
            'type'        => $data['type'],
            'amount'      => $data['amount'],
            'date'        => $data['date'],
            'category_id' => $category->id,
            'asset_id'    => $asset->id,
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('setup.done')
            ->with('success', 'Transaksi pertama kamu tersimpan.');
    }

    /** The first transaction is explicitly optional. */
    public function skipTransaction(Request $request): RedirectResponse
    {
        return redirect()->route('setup.done');
    }

    // ------------------------------------------------------------- step 4: done

    public function done(Request $request): View
    {
        $user = $request->user();

        return view('setup.done', [
            'progress' => SetupProgress::summary($user),
            'nama'     => $user->nama_lengkap ?: $user->username,
            'ringkas'  => [
                'aset'      => $user->assets()->count(),
                'kategori'  => $user->categories()->count(),
                'transaksi' => $user->transactions()->count(),
            ],
        ]);
    }

    /** Release the account into the app. */
    public function finish(Request $request): RedirectResponse
    {
        $user = $request->user();

        $user->markOnboardingComplete();

        return redirect()->route('dashboard')
            ->with('success', 'Setup selesai. Selamat datang di Money Record!');
    }
}