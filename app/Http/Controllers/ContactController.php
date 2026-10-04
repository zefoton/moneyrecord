<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);

        Contact::create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', 'Kontak "'.$data['name'].'" ditambahkan.');
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        abort_unless($contact->user_id === $request->user()->id, 404);

        $contact->update($this->validatePayload($request));

        return back()->with('success', 'Kontak diperbarui.');
    }

    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        abort_unless($contact->user_id === $request->user()->id, 404);

        // Debt rows keep existing; only the contact link is cleared.
        $contact->delete();

        return back()->with('success', 'Kontak dihapus.');
    }

    /**
     * @return array{name: string, phone: string|null, email: string|null, notes: string|null}
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email:rfc', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'name' => 'nama',
        ]);

        return [
            'name'  => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];
    }
}
