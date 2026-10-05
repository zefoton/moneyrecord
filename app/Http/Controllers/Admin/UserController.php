<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staff user management.
 *
 * Hard rule: the superadmin (owner) account can never be deleted, suspended,
 * demoted, or have its role changed — not even by another admin. Losing it
 * would lock everyone out of the panel permanently.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q'    => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(UserRole::values())],
        ]);

        $users = User::query()
            ->withCount(['assets', 'transactions', 'debts'])
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('nama_lengkap', 'like', "%{$q}%");
                });
            })
            ->when($filter['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            // CASE instead of FIELD(): portable across MySQL and SQLite.
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'filter' => $filter,
            'roles' => UserRole::cases(),
        ]);
    }

    /** Change a role. Only a superadmin may grant or revoke admin. */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([UserRole::User->value, UserRole::Admin->value])],
        ], [
            'role.in' => 'Peran tidak valid.',
        ]);

        $actor = $request->user();

        if ($user->isOwner()) {
            return back()->with('error', 'Peran Super Admin tidak bisa diubah.');
        }

        if (! $actor->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa mengubah peran pengguna.');
        }

        // Superadmin is granted only via `moneyrecord:make-superadmin`, so
        // this endpoint can never mint a second owner.
        if ($data['role'] === UserRole::SuperAdmin->value) {
            return back()->with('error',
                'Peran Super Admin hanya bisa diberikan lewat perintah sistem.');
        }

        $target = UserRole::from($data['role']);
        $user->role = $target;
        $user->save();

        return back()->with('success', $user->username.' sekarang berperan '.$target->label().'.');
    }

    public function toggleSuspension(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($user->isOwner()) {
            return back()->with('error', 'Akun Super Admin tidak bisa dinonaktifkan.');
        }

        if ($actor->id === $user->id) {
            return back()->with('error', 'Kamu tidak bisa menonaktifkan akun sendiri.');
        }

        if (! $actor->isSuperAdmin() && $user->isSuperAdmin()) {
            return back()->with('error', 'Tidak diizinkan.');
        }

        $user->is_suspended = ! $user->is_suspended;
        $user->save();

        // There is no API-token table (auth is session based), so suspension is
        // enforced by EnsureUserHasRole on the target's next request, which
        // flushes their session and bounces them to the login screen.
        return back()->with('success', $user->username.($user->is_suspended
            ? ' dinonaktifkan.'
            : ' diaktifkan kembali.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isOwner()) {
            return back()->with('error', 'Akun Super Admin tidak bisa dihapus.');
        }

        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Kamu tidak bisa menghapus akun sendiri.');
        }

        if (! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa menghapus pengguna.');
        }

        $name = $user->username;
        $user->delete();   // cascades to assets, transactions, debts, ...

        return back()->with('success', 'Pengguna '.$name.' beserta seluruh datanya dihapus.');
    }

    /** Create an account on a user's behalf (support scenario). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:50'],
            'username'     => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'email'        => ['required', 'email:rfc', 'max:100', 'unique:users,email'],
            'no_tlpn'      => ['nullable', 'string', 'max:20'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
            'role'         => ['required', Rule::in([UserRole::User->value, UserRole::Admin->value])],
        ], [], [
            'nama_lengkap' => 'nama lengkap',
            'no_tlpn' => 'nomor telepon',
        ]);

        $role = UserRole::from($data['role']);

        if ($role === UserRole::Admin && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa membuat akun admin.');
        }

        User::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'username'     => $data['username'],
            'email'        => mb_strtolower($data['email']),
            'no_tlpn'      => $data['no_tlpn'] ?? null,
            'password'     => $data['password'],
            'role'         => $role,
        ]);

        return back()->with('success', 'Akun '.$data['username'].' dibuat.');
    }
}
