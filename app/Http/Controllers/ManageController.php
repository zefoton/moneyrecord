<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Contact;
use App\Support\CategoryTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manages the two simple lookup tables that transaction and debt forms depend
 * on: categories and contacts. Both live behind the "Kelola" tab of the Aset
 * page so the sidebar stays short.
 */
class ManageController extends Controller
{
    public function categories(Request $request): View
    {
        $user = $request->user();

        return view('pages.categories', [
            'income'  => $user->categories()->where('type', 'income')->withCount('transactions')->get(),
            'expense' => $user->categories()->where('type', 'expense')->withCount('transactions')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $this->validateCategory($request);

        $exists = Category::query()
            ->where('user_id', $user->id)
            ->where('name', $data['name'])
            ->where('type', $data['type'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'Kategori "'.$data['name'].'" sudah ada untuk jenis tersebut.');
        }

        $order = (new Category)->nextDisplayOrder($user->id, $data['type']);
        $palette = CategoryTemplates::paletteAt($data['type'], max(0, $order - 1));

        Category::create([
            'user_id'       => $user->id,
            'name'          => $data['name'],
            'type'          => $data['type'],
            'icon'          => $data['icon'] ?? $palette['icon'],
            'color'         => $data['color'] ?? $palette['color'],
            'display_order' => $order,
        ]);

        return back()->with('success', 'Kategori "'.$data['name'].'" ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $data = $this->validateCategory($request);

        $dupe = Category::query()
            ->where('user_id', $request->user()->id)
            ->where('name', $data['name'])
            ->where('type', $data['type'])
            ->whereKeyNot($category->id)
            ->exists();

        if ($dupe) {
            return back()->with('error', 'Sudah ada kategori lain dengan nama itu.');
        }

        $category->update([
            'name'  => $data['name'],
            'type'  => $data['type'],
            'icon'  => $data['icon'] ?? $category->icon,
            'color' => $data['color'] ?? $category->color,
        ]);

        return back()->with('success', 'Kategori diperbarui.');
    }

    /**
     * @return array{name: string, type: string, icon: ?string, color: ?string}
     */
    private function validateCategory(Request $request): array
    {
        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'type'  => ['required', 'in:income,expense'],
            'icon'  => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [], ['name' => 'nama kategori']);

        return [
            'name'  => $validated['name'],
            'type'  => $validated['type'],
            'icon'  => $validated['icon'] ?? null,
            'color' => $validated['color'] ?? null,
        ];
    }

    /**
     * Deleting a category keeps its transactions: the FK is ON DELETE SET NULL,
     * so history survives and simply becomes "uncategorised".
     */
    public function destroyCategory(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $count = $category->transactions()->count();
        $category->delete();

        return back()->with(
            'success',
            'Kategori dihapus. '.($count > 0
                ? $count.' transaksi terkait kini tanpa kategori.'
                : 'Tidak ada transaksi yang terpengaruh.')
        );
    }

    public function contacts(Request $request): View
    {
        $user = $request->user();

        // SUM() needs its own grouped query; it cannot share a builder with a
        // COUNT() because MariaDB rejects mixing aggregates without GROUP BY.
        $sisa = \App\Models\Debt::query()
            ->ownedBy($user->id)
            ->outstanding()
            ->selectRaw('type, COALESCE(SUM(amount - paid_amount), 0) as sisa')
            ->groupBy('type')
            ->pluck('sisa', 'type');

        return view('pages.contacts', [
            'contacts'     => $user->contacts()->withCount('debts')->get(),
            'totalPiutang' => (float) ($sisa[\App\Models\Debt::TYPE_PIUTANG] ?? 0),
            'totalHutang'  => (float) ($sisa[\App\Models\Debt::TYPE_HUTANG] ?? 0),
        ]);
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $data = $this->validateContact($request);

        Contact::create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', 'Kontak "'.$data['name'].'" ditambahkan.');
    }

    public function updateContact(Request $request, Contact $contact): RedirectResponse
    {
        abort_unless($contact->user_id === $request->user()->id, 404);

        $contact->update($this->validateContact($request));

        return back()->with('success', 'Kontak diperbarui.');
    }

    public function destroyContact(Request $request, Contact $contact): RedirectResponse
    {
        abort_unless($contact->user_id === $request->user()->id, 404);

        $count = $contact->debts()->count();
        $contact->delete();

        return back()->with('success', 'Kontak dihapus. '
            .($count > 0 ? $count.' catatan utang piutang tetap ada.' : ''));
    }

    /** @return array{name: string, phone: string|null, email: string|null, notes: string|null} */
    private function validateContact(Request $request): array
    {
        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email:rfc', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['name' => 'nama']);

        return [
            'name'  => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];
    }
}
