<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Services\DebtService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Piutang (receivable) & Hutang (payable).
 *
 * Balance effects live in DebtService / BalanceService; this controller only
 * handles validation, authorisation and presentation.
 */
class DebtController extends Controller
{
    public function __construct(private readonly DebtService $debts) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'type'   => ['nullable', Rule::in([Debt::TYPE_PIUTANG, Debt::TYPE_HUTANG])],
            'status' => ['nullable', Rule::in([Debt::STATUS_UNPAID, Debt::STATUS_PARTIAL, Debt::STATUS_PAID, Debt::STATUS_CANCELLED])],
        ]);

        $user = $request->user();

        $rows = Debt::query()
            ->ownedBy($user->id)
            ->with(['asset', 'contact'])
            ->when($validated['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($validated['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw(
                "CASE status WHEN 'unpaid' THEN 1 WHEN 'partial' THEN 2 "
                ."WHEN 'paid' THEN 3 ELSE 4 END"
            )
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->paginate(20)
            ->withQueryString();

        // Totals across the whole book, not just the filtered page.
        // Two separate queries on purpose: SUM() needs GROUP BY, COUNT() does not,
        // and mixing them in one builder is what MariaDB rejects.
        $outstanding = Debt::query()
            ->ownedBy($user->id)
            ->outstanding();

        $sisaPerJenis = (clone $outstanding)
            ->selectRaw('type, COALESCE(SUM(amount - paid_amount), 0) as sisa')
            ->groupBy('type')
            ->pluck('sisa', 'type');

        $jumlahLewat = (clone $outstanding)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        return view('pages.debts.index', [
            'rows'    => $rows,
            'filter'  => $validated,
            'aset'    => $user->assets,
            'kontak'  => $user->contacts,
            'totalPiutang' => (float) ($sisaPerJenis[Debt::TYPE_PIUTANG] ?? 0),
            'totalHutang'  => (float) ($sisaPerJenis[Debt::TYPE_HUTANG] ?? 0),
            'jumlahLewat'   => $jumlahLewat,
        ]);
    }

    public function create(Request $request): View
    {
        return view('pages.debts.form', [
            'debt'   => null,
            'aset'   => $request->user()->assets,
            'kontak' => $request->user()->contacts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $debt = $this->debts->create($request->user(), $this->validatePayload($request));

        $label = $debt->type === Debt::TYPE_PIUTANG ? 'Piutang' : 'Hutang';

        return redirect()->route('debts.show', $debt)
            ->with('success', $label.' untuk "'.$debt->name.'" berhasil dicatat.');
    }

    public function show(Request $request, Debt $debt): View
    {
        abort_unless($debt->user_id === $request->user()->id, 404);

        $debt->load(['asset', 'contact', 'payments']);

        return view('pages.debts.show', [
            'debt' => $debt,
            'aset' => $request->user()->assets,
        ]);
    }

    public function edit(Request $request, Debt $debt): View
    {
        abort_unless($debt->user_id === $request->user()->id, 404);

        return view('pages.debts.form', [
            'debt'   => $debt,
            'aset'   => $request->user()->assets,
            'kontak' => $request->user()->contacts,
        ]);
    }

    public function update(Request $request, Debt $debt): RedirectResponse
    {
        abort_unless($debt->user_id === $request->user()->id, 404);

        $this->debts->update($debt, $this->validatePayload($request));

        return redirect()->route('debts.show', $debt)
            ->with('success', 'Data utang piutang berhasil diperbarui.');
    }

    public function destroy(Request $request, Debt $debt): RedirectResponse
    {
        abort_unless($debt->user_id === $request->user()->id, 404);

        $this->debts->delete($debt);

        return redirect()->route('debts.index')
            ->with('success', 'Data utang piutang dihapus dan saldo aset dikembalikan.');
    }

    public function pay(Request $request, Debt $debt): RedirectResponse
    {
        abort_unless($debt->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'amount'       => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'method'       => ['nullable', 'string', 'max:50'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ], [
            'amount.gt' => 'Nominal pembayaran harus lebih dari nol.',
        ], [
            'amount' => 'nominal',
            'payment_date' => 'tanggal bayar',
        ]);

        $this->debts->recordPayment(
            $debt,
            $data['amount'],
            $data['payment_date'],
            $data['method'] ?? null,
            $data['notes'] ?? null,
        );

        return back()->with('success', 'Pembayaran '.Money::rupiah($data['amount']).' berhasil dicatat.');
    }

    public function cancel(Request $request, Debt $debt): RedirectResponse
    {
        abort_unless($debt->user_id === $request->user()->id, 404);

        $this->debts->cancel($debt);

        return back()->with('success', 'Utang piutang dibatalkan dan saldo aset dikembalikan.');
    }

    public function deletePayment(Request $request, \App\Models\DebtPayment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 404);

        $this->debts->deletePayment($payment);

        return back()->with('success', 'Riwayat pembayaran dihapus dan saldo aset disesuaikan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'type'         => ['required', Rule::in([Debt::TYPE_PIUTANG, Debt::TYPE_HUTANG])],
            'name'         => ['required', 'string', 'max:100'],
            'amount'       => ['required', 'numeric', 'gt:0'],
            'date'         => ['required', 'date'],
            'due_date'     => ['nullable', 'date', 'after_or_equal:date'],
            'description'  => ['nullable', 'string', 'max:1000'],
            'asset_id'     => ['required', 'uuid'],
            'contact_id'   => ['nullable', 'uuid'],
        ], [
            'amount.gt' => 'Nominal harus lebih dari nol.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal dibuat.',
            'asset_id.required' => 'Pilih aset yang dipakai untuk hutang piutang ini.',
        ], [
            'name'     => 'nama',
            'amount'   => 'nominal',
            'date'     => 'tanggal',
            'due_date' => 'jatuh tempo',
            'asset_id' => 'aset',
        ]);

        return $validated;
    }
}
