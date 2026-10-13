<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $semuaAset = $user->assets()->withCount('transactions')->get();
        $totalSaldo = $semuaAset->sum(fn (Asset $a) => (float) $a->balance);

        // Daily trend / history of balance for the area chart (last 30 days)
        $dari = \Carbon\CarbonImmutable::now()->subDays(29)->startOfDay();
        $sampai = \Carbon\CarbonImmutable::now()->endOfDay();
        $spark = \App\Support\Statistik::sparklineHarian($user, $dari, $sampai, $semuaAset);
        $chartSaldo = [];
        $cursor = $dari->copy();
        foreach ($spark['saldo'] as $i => $val) {
            $chartSaldo[] = [
                'label' => \App\Support\Tanggal::pendek($cursor),
                'value' => (int) $val,
            ];
            $cursor = $cursor->addDay();
        }

        $viewMode = $request->query('view', session('assets_view', 'grid'));
        if ($request->has('view')) {
            session(['assets_view' => $viewMode]);
        }

        return view('pages.assets', [
            'aset'       => $semuaAset,
            'jenisAset'  => AssetType::cases(),
            'totalSaldo' => $totalSaldo,
            'terpilih'   => session('selected_assets', []),
            'chartSaldo' => $chartSaldo,
            'viewMode'   => in_array($viewMode, ['grid', 'list'], true) ? $viewMode : 'grid',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'balance' => ['nullable', 'numeric'],
            'type'    => ['required', Rule::in(AssetType::values())],
        ], [], [
            'balance' => 'saldo awal',
            'type'    => 'jenis',
        ]);

        $user = $request->user();

        Asset::create([
            'user_id'       => $user->id,
            'name'          => $data['name'],
            // Opening balance seeds the asset, so it is written directly.
            'balance'       => \App\Support\Money::parse($data['balance'] ?? 0),
            'type'          => $data['type'],
            'display_order' => (int) $user->assets()->max('display_order') + 1,
        ]);

        return back()->with('success', 'Aset "'.$data['name'].'" berhasil ditambahkan.');
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        abort_unless($asset->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'balance' => ['required', 'numeric'],
            'type'    => ['required', Rule::in(AssetType::values())],
        ]);

        // Legacy feature kept: the balance can be overwritten by hand to match
        // a real-world statement.
        $asset->update([
            'name'    => $data['name'],
            'balance' => \App\Support\Money::parse($data['balance']),
            'type'    => $data['type'],
        ]);

        return back()->with('success', 'Aset berhasil diperbarui.');
    }

    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        abort_unless($asset->user_id === $request->user()->id, 404);

        // Legacy guard: an asset with money in it cannot be deleted.
        if ((float) $asset->balance !== 0.0) {
            return back()->with(
                'error',
                'Aset "'.$asset->name.'" masih memiliki saldo. Pindahkan atau hapus transaksinya dulu.'
            );
        }

        $asset->delete();

        return back()->with('success', 'Aset berhasil dihapus.');
    }

    /**
     * Persist the dashboard's "Uangmu" selection in the session.
     */
    public function saveSelected(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'assets' => ['nullable', 'array'],
            'assets.*' => ['uuid'],
        ])['assets'] ?? [];

        // Only keep ids this user actually owns.
        $valid = $request->user()->assets->pluck('id')->all();
        $chosen = array_values(array_intersect($ids, $valid));

        $request->session()->put('selected_assets', $chosen);

        return back()->with('success', 'Pilihan aset disimpan.');
    }

    /**
     * Drag-and-drop reorder from the assets page.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $order = $request->validate([
            'order'   => ['required', 'array'],
            'order.*' => ['uuid'],
        ])['order'];

        $valid = $request->user()->assets->pluck('id')->all();

        DB::transaction(function () use ($order, $valid) {
            foreach ($order as $index => $id) {
                if (! in_array($id, $valid, true)) {
                    continue;
                }

                Asset::query()->whereKey($id)->update(['display_order' => $index + 1]);
            }
        });

        return back()->with('success', 'Urutan aset tersimpan.');
    }
}
