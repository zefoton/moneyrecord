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

        $rows = Transaction::query()
            ->ownedBy($user->id)
            ->with(['category', 'asset', 'toAsset'])
            ->when($filter['q'] ?? null, fn ($q, $search) => $q->where(function ($sub) use ($search) {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            }))
            ->when($filter['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filter['from'] ?? null, fn ($q, $from) => $q->whereDate('date', '>=', $from))
            ->when($filter['to'] ?? null, fn ($q, $to) => $q->whereDate('date', '<=', $to))
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('pages.transactions', [
            'rows'      => $rows,
            'filter'    => $filter,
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

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);

        // Batch mode: rows[] present.
        if (isset($data['rows']) && is_array($data['rows']) && $data['rows'] !== []) {
            $this->transactions->createMany($request->user(), $data['rows']);

            return redirect()->route('transactions.index')
                ->with('success', count($data['rows']).' transaksi berhasil disimpan.');
        }

        $this->transactions->create($request->user(), $data);

        return redirect()->route('transactions.index')
            ->with('success', 'Transaksi berhasil disimpan.');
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

        $this->transactions->update($trx, $this->validatePayload($request));

        return redirect()->route('transactions.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Request $request, Transaction $trx): RedirectResponse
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
        $validated = $request->validate([
            'type'        => ['required', Rule::in(Transaction::types())],
            'date'        => ['required', 'date'],
            'amount'      => ['required', 'numeric', 'gt:0'],
            'category_id' => ['nullable', 'uuid'],
            'asset_id'    => ['required', 'uuid'],
            'to_asset_id' => ['nullable', 'uuid'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes'       => ['nullable', 'string', 'max:2000'],

            'rows'        => ['nullable', 'array', 'max:50'],
            'rows.*.type' => ['required', Rule::in(Transaction::types())],
            'rows.*.date' => ['required', 'date'],
            'rows.*.amount' => ['required', 'numeric', 'gt:0'],
            'rows.*.category_id' => ['nullable', 'uuid'],
            'rows.*.asset_id' => ['required', 'uuid'],
            'rows.*.to_asset_id' => ['nullable', 'uuid'],
            'rows.*.description' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.gt' => 'Nominal harus lebih dari nol.',
            'rows.*.amount.gt' => 'Nominal harus lebih dari nol.',
        ], [
            'asset_id' => 'aset',
            'to_asset_id' => 'aset tujuan',
            'category_id' => 'kategori',
        ]);

        // Unbatch: rows[] wins over the single-field payload.
        if (! empty($validated['rows'])) {
            return ['rows' => $validated['rows']];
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
