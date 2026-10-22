<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionService;
use App\Support\Tanggal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    /**
     * Transaction list with search + type filter.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $filter = $request->validate([
            'q'     => ['nullable', 'string', 'max:120'],
            'type'  => ['nullable', Rule::in(Transaction::types())],
            'from'  => ['nullable', 'date'],
            'to'    => ['nullable', 'date'],
        ]);

        $hasFilter = collect($filter)->contains(fn ($v) => $v !== null && $v !== '');
        $limited = false;

        $query = Transaction::query()
            ->ownedBy($user->id)
            ->with(['category', 'asset', 'toAsset'])
            ->when(filled($filter['q'] ?? null), function ($q) use ($filter) {
                $search = $filter['q'];
                $q->where(function ($sub) use ($search) {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($filter['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filter['from'] ?? null, fn ($q, $from) => $q->whereDate('date', '>=', $from))
            ->when($filter['to'] ?? null, fn ($q, $to) => $q->whereDate('date', '<=', $to))
            ->orderByDesc('date')
            ->orderByDesc('created_at');

        // Feedback: without a filter this page is a tidy log — the ten latest
        // transactions and a button to the full Riwayat page, not a paginated
        // dump of the whole ledger. Searching/filtering falls back to the full
        // paginated result set so a find still works across everything.
        if ($hasFilter) {
            $rows = $query->paginate(25)->withQueryString();
        } else {
            $rows = $query->limit(10)->get();
            $limited = true;
        }

        return view('pages.transactions', [
            'rows'      => $rows,
            'filter'    => $filter,
            'limited'   => $limited,
            'aset'      => $user->assets,
            'kategori'  => $user->categories,
        ]);
    }

    /**
     * Multi-row entry form — the legacy feature that lets a user log several
     * transactions in one go.
     */
    public function create(Request $request): View
    {
        return view('pages.transaction-form', [
            'transaction' => null,
            'aset'     => $request->user()->assets,
            'kategori' => $request->user()->categories,
            'multi'    => true,
        ]);
    }

    public function store(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $this->validatePayload($request);

        // Batch mode: rows[] present.
        if (isset($data['rows']) && is_array($data['rows']) && $data['rows'] !== []) {
            $this->transactions->createMany($request->user(), $data['rows']);
            $message = count($data['rows']).' transaksi berhasil disimpan.';

            if ($request->expectsJson()) {
                $request->session()->flash('success', $message);

                return response()->json([
                    'ok'       => true,
                    'success'  => true,
                    'message'  => $message,
                    'redirect' => route('transactions.index'),
                ]);
            }

            return redirect()->route('transactions.index')
                ->with('success', $message);
        }

        $this->transactions->create($request->user(), $data);
        $message = 'Transaksi berhasil disimpan.';

        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json([
                'ok'       => true,
                'success'  => true,
                'message'  => $message,
                'redirect' => route('transactions.index'),
            ]);
        }

        return redirect()->route('transactions.index')
            ->with('success', $message);
    }

    public function edit(Request $request, Transaction $trx): View
    {
        $this->authorizeOwner($request, $trx);

        return view('pages.transaction-form', [
            'transaction' => $trx,
            'aset'     => $request->user()->assets,
            'kategori' => $request->user()->categories,
            'multi'    => false,
        ]);
    }

    public function update(Request $request, Transaction $trx): RedirectResponse
    {
        $this->authorizeOwner($request, $trx);

        $data = $this->validatePayload($request);
        if ($data['image_path'] === null) {
            $data['image_path'] = $trx->image_path;
        }

        $this->transactions->update($trx, $data);

        return redirect()->route('transactions.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Request $request, Transaction $trx): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->authorizeOwner($request, $trx);

        $this->transactions->delete($trx);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Transaksi dihapus.']);
        }

        return back()->with('success', 'Transaksi dihapus.');
    }

    // ----------------------------------------------------------------- helpers

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $attributes = [
            'asset_id' => 'aset',
            'to_asset_id' => 'aset tujuan',
            'category_id' => 'kategori',
        ];

        // Batch mode: /transaksi/tambah ships rows[] only — nothing top-level.
        // Requiring the single-transaction fields in this mode bounced every
        // batch save with "The type field is required." despite valid rows.
        $batchRows = $request->input('rows');
        $isBatch = is_array($batchRows) && $batchRows !== [];

        $rules = $isBatch ? [
            'rows' => ['required', 'array', 'max:100'],
            'rows.*.type' => ['required', Rule::in(Transaction::types())],
            'rows.*.date' => ['required', 'date'],
            'rows.*.amount' => ['required', 'numeric', 'gt:0'],
            'rows.*.category_id' => ['nullable', 'uuid'],
            'rows.*.asset_id' => ['required', 'uuid'],
            'rows.*.to_asset_id' => ['nullable', 'uuid'],
            'rows.*.description' => ['nullable', 'string', 'max:255'],
            'rows.*.notes' => ['nullable', 'string', 'max:2000'],
        ] : [
            'type'        => ['required', Rule::in(Transaction::types())],
            'date'        => ['required', 'date'],
            'amount'      => ['required', 'numeric', 'gt:0'],
            'category_id' => ['nullable', 'uuid'],
            'asset_id'    => ['required', 'uuid'],
            'to_asset_id' => ['nullable', 'uuid'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes'       => ['nullable', 'string', 'max:2000'],
            'image'       => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        $validated = $request->validate($rules, [
            'amount.gt' => 'Nominal harus lebih dari nol.',
            'rows.*.amount.gt' => 'Nominal harus lebih dari nol.',
        ], array_merge($attributes, [
            'rows.*.asset_id' => 'aset',
            'rows.*.to_asset_id' => 'aset tujuan',
            'rows.*.category_id' => 'kategori',
        ]));

        if ($isBatch) {
            return ['rows' => $validated['rows']];
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('receipts', 'public');
        } elseif ($request->filled('image_path')) {
            $imagePath = $request->input('image_path');
        }

        return [
            'type'        => $validated['type'],
            'date'        => $validated['date'],
            'amount'      => $validated['amount'],
            'category_id' => $validated['category_id'] ?? null,
            'asset_id'    => $validated['asset_id'],
            'to_asset_id' => $validated['to_asset_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'notes'       => $validated['notes'] ?? null,
            'image_path'  => $imagePath,
        ];
    }

    /**
     * Route-model binding gives us the record; this guards tenant isolation so a
     * guessed UUID from another account can never be edited.
     */
    private function authorizeOwner(Request $request, Transaction $trx): void
    {
        abort_unless($trx->user_id === $request->user()->id, 404);
    }
}
