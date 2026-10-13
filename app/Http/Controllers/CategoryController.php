<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\CategoryTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);
        $user = $request->user();

        $exists = Category::query()
            ->where('user_id', $user->id)
            ->where('name', $data['name'])
            ->where('type', $data['type'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'Kategori dengan nama itu sudah ada untuk jenis tersebut.',
            ]);
        }

        $palette = CategoryTemplates::paletteAt($data['type'], (new Category)->nextDisplayOrder($user->id, $data['type']));

        Category::create([
            'user_id'       => $user->id,
            'name'          => $data['name'],
            'type'          => $data['type'],
            'icon'          => $data['icon'] ?? $palette['icon'],
            'color'         => $data['color'] ?? $palette['color'],
            'display_order' => (new Category)->nextDisplayOrder($user->id, $data['type']),
        ]);

        return back()->with('success', 'Kategori "'.$data['name'].'" ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $data = $this->validatePayload($request, $category);

        $category->update($data);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        // Legacy behaviour kept: transactions survive, their category is unset.
        $category->delete();

        return back()->with('success', 'Kategori dihapus. Transaksi terkait kini tanpa kategori.');
    }

    /**
     * @return array{name: string, type: string, icon: ?string, color: ?string}
     */
    private function validatePayload(Request $request, ?Category $existing = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'icon' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        return [
            'name' => $validated['name'],
            'type' => $validated['type'],
            'icon' => $validated['icon'] ?? null,
            'color' => $validated['color'] ?? null,
        ];
    }
}
