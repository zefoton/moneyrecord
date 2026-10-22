<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Asset;
use App\Support\Money;
use App\Support\Tanggal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('pages.profile', [
            'user'       => $user,
            'jumlahAset' => $user->assets()->count(),
            'jumlahTrx'  => Transaction::query()->ownedBy($user->id)->count(),
            'totalSaldo' => $user->assets->sum(fn (Asset $a) => (float) $a->balance),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:50'],
            'email'        => ['required', 'email:rfc,dns', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'username'     => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'no_tlpn'      => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
        ], [
            'email.unique'   => 'Email ini sudah dipakai akun lain.',
            'username.unique' => 'Username ini sudah dipakai akun lain.',
            'username.regex' => 'Username hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.',
        ], [
            'nama_lengkap' => 'nama lengkap',
            'no_tlpn' => 'nomor telepon',
        ]);

        $user->update([
            'nama_lengkap' => $data['nama_lengkap'],
            'email'        => mb_strtolower($data['email']),
            'username'     => $data['username'],
            'no_tlpn'      => $data['no_tlpn'] ?? null,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.confirmed'        => 'Konfirmasi password baru tidak cocok.',
        ], [
            'current_password' => 'password lama',
            'password'         => 'password baru',
        ]);

        $user = $request->user();

        // Guard against a stolen session changing the password.
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password lama salah.',
            ]);
        }

        $user->update(['password' => $data['password']]);   // hashed by cast

        // Invalidate every other session.
        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diubah. Sesi lain sudah dikeluarkan.');
    }
}
