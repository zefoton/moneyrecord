<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staff user management (Modul 2 of the admin brief).
 *
 * Hard rules:
 *  - The superadmin (owner) account can never be deleted, suspended, banned,
 *    force-logged-out, reset, or edited — not even by another admin. Losing it
 *    would lock everyone out of the panel permanently.
 *  - Nobody can act on their own account.
 *  - Destructive actions (ban, delete, impersonate, password reset) are
 *    superadmin-only. Regular staff may suspend and force-logout, but never an
 *    admin or the owner.
 *  - Ban is permanent; suspend is temporary and may carry an auto-expiry.
 *    Suspending someone who is banned is an error — lift the ban first.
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

    // ---------------------------------------------------------------- helpers

    /** @return string|null an error message when the account may not be touched. */
    private function ownerOrSelfGuard(Request $request, User $user): ?string
    {
        if ($user->isOwner()) {
            return 'Akun Super Admin tidak bisa diubah dari panel.';
        }

        if ($request->user()->id === $user->id) {
            return 'Kamu tidak bisa melakukan tindakan ini pada akun sendiri.';
        }

        return null;
    }

    /**
     * Staff admins may act on regular users only; hitting an admin (or the
     * owner) is a superadmin privilege.
     */
    private function staffPrivilegeGuard(Request $request, User $user): ?string
    {
        if (! $request->user()->isSuperAdmin() && $user->isAdmin()) {
            return 'Hanya Super Admin yang bisa menindak akun admin.';
        }

        return null;
    }

    private function purgeSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    // ---------------------------------------------------------------- CRUD

    /** Create an account on a user's behalf (support scenario). */
    public function store(Request $request, AdminAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:50'],
            'username'     => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.-]+$/', 'unique:users,username'],
            'email'        => ['required', 'email:rfc', 'max:100', 'unique:users,email'],
            'no_tlpn'      => ['nullable', 'string', 'max:20'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
            'role'         => ['required', Rule::in([UserRole::User->value, UserRole::Admin->value])],
        ], [
            'username.regex' => 'Username hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.',
            'username.unique' => 'Username ini sudah dipakai.',
            'email.unique' => 'Email ini sudah terdaftar.',
        ], [
            'nama_lengkap' => 'nama lengkap',
            'no_tlpn' => 'nomor telepon',
        ]);

        $role = UserRole::from($data['role']);

        if ($role === UserRole::Admin && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa membuat akun admin.');
        }

        $created = User::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'username'     => $data['username'],
            'email'        => mb_strtolower($data['email']),
            'no_tlpn'      => $data['no_tlpn'] ?? null,
            'password'     => $data['password'],
            'role'         => $role,
        ]);

        // Password excluded on purpose: AdminAudit::redact() drops it anyway,
        // but never putting it in the argument list keeps it out of stack
        // traces and debug dumps of the pending payload.
        $audit->record(
            $request->user(),
            'user.created',
            $created,
            [],
            ['username' => $created->username, 'email' => $created->email, 'role' => $role->value],
            'Akun '.$created->username.' dibuat sebagai '.$role->label()
        );

        return back()->with('success', 'Akun '.$data['username'].' dibuat.');
    }

    /** Update a profile from the panel (Modul 2 CRUD: edit). */
    public function update(Request $request, User $user, AdminAudit $audit): RedirectResponse
    {
        if (($guard = $this->ownerOrSelfGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if (($guard = $this->staffPrivilegeGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:50'],
            'username'     => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email'        => ['required', 'email:rfc', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'no_tlpn'      => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'role'         => ['sometimes', Rule::in([UserRole::User->value, UserRole::Admin->value])],
        ], [
            'username.regex' => 'Username hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.',
            'username.unique' => 'Username ini sudah dipakai.',
            'email.unique' => 'Email ini sudah terdaftar.',
        ], [
            'nama_lengkap' => 'nama lengkap',
            'no_tlpn' => 'nomor telepon',
        ]);

        $old = [
            'nama_lengkap' => $user->nama_lengkap,
            'username'     => $user->username,
            'email'        => $user->email,
            'no_tlpn'      => $user->no_tlpn,
        ];

        $user->nama_lengkap = $data['nama_lengkap'];
        $user->username     = $data['username'];
        $user->email        = mb_strtolower($data['email']);
        $user->no_tlpn      = $data['no_tlpn'] ?? null;
        $user->save();

        [$changedOld, $changedNew] = AdminAudit::diff($old, [
            'nama_lengkap' => $user->nama_lengkap,
            'username'     => $user->username,
            'email'        => $user->email,
            'no_tlpn'      => $user->no_tlpn,
        ]);

        $audit->record(
            $request->user(),
            'user.updated',
            $user,
            $changedOld,
            $changedNew,
            'Data akun '.$user->username.' diperbarui'
        );

        return back()->with('success', 'Data akun '.$user->username.' diperbarui.');
    }

    /** Change a role. Only a superadmin may grant or revoke admin. */
    public function updateRole(Request $request, User $user, AdminAudit $audit): RedirectResponse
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
        $before = $user->role;
        $user->role = $target;
        $user->save();

        // A role change is the highest-leverage action in the panel — it decides
        // who can edit everyone else's money — so it is audited with both sides
        // of the change rather than a bare action name.
        $audit->record(
            $request->user(),
            'user.role_changed',
            $user,
            ['role' => $before->value],
            ['role' => $target->value],
            $user->username.': '.$before->label().' → '.$target->label()
        );

        return back()->with('success', $user->username.' sekarang berperan '.$target->label().'.');
    }

    // ---------------------------------------------------- suspend / ban

    public function suspend(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        if (($guard = $this->ownerOrSelfGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if (($guard = $this->staffPrivilegeGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if ($user->isBanned()) {
            return back()->with('error', 'Akun ini sudah diblokir permanen; cabut ban dulu sebelum menyuspen.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:200'],
            'until'  => ['nullable', 'date'],
        ], [], ['reason' => 'alasan', 'until' => 'sampai tanggal']);

        $until = $data['until'] ?? null;

        if ($until !== null && CarbonImmutable::parse($until)->lt(CarbonImmutable::today())) {
            return back()->with('error', 'Batas waktu suspen harus hari ini atau nanti.');
        }

        $this->purgeSessions($user);

        $user->forceFill([
            'is_suspended'      => true,
            'suspension_reason' => $data['reason'],
            'suspended_until'   => $until !== null ? CarbonImmutable::parse($until)->endOfDay() : null,
            'banned_at'         => null,
            'banned_reason'     => null,
        ])->save();

        $audit->record(
            $request->user(),
            'user.suspended',
            $user,
            ['is_suspended' => false],
            ['is_suspended' => true, 'reason' => $data['reason'], 'until' => $until],
            $user->username.' disuspen'.($until !== null ? ' sampai '.$until : '')
        );
        $security->record(SecurityLog::ACCOUNT_SUSPENDED, $user, 'success', $request->route()?->getName(), [
            'reason' => $data['reason'],
            'until'  => $until,
        ]);

        return back()->with('success', $user->username.' disuspen'.($until !== null ? ' sampai '.$until : '').'.');
    }

    public function unsuspend(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        if (($guard = $this->ownerOrSelfGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if (($guard = $this->staffPrivilegeGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if (! $user->isSuspended()) {
            return back()->with('error', $user->username.' sedang tidak dalam status suspen.');
        }

        $user->forceFill([
            'is_suspended'      => false,
            'suspension_reason' => null,
            'suspended_until'   => null,
        ])->save();

        $audit->record(
            $request->user(),
            'user.unsuspended',
            $user,
            ['is_suspended' => true],
            ['is_suspended' => false],
            $user->username.' diaktifkan kembali (suspen dicabut)'
        );
        $security->record(SecurityLog::ACCOUNT_UNSUSPENDED, $user);

        return back()->with('success', $user->username.' diaktifkan kembali.');
    }

    public function ban(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        if (($guard = $this->ownerOrSelfGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if (! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa memblokir akun secara permanen.');
        }

        if ($user->isBanned()) {
            return back()->with('error', $user->username.' sudah diblokir permanen.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:200'],
        ], [], ['reason' => 'alasan']);

        $this->purgeSessions($user);

        $user->forceFill([
            'banned_at'         => now(),
            'banned_reason'     => $data['reason'],
            'is_suspended'      => true,
            'suspension_reason' => null,
            'suspended_until'   => null,
        ])->save();

        $audit->record(
            $request->user(),
            'user.banned',
            $user,
            ['banned_at' => null],
            ['banned_at' => $user->banned_at, 'reason' => $data['reason']],
            $user->username.' diblokir permanen: '.$data['reason']
        );
        $security->record(SecurityLog::ACCOUNT_BANNED, $user, 'success', $request->route()?->getName(), [
            'reason' => $data['reason'],
        ]);

        return back()->with('success', $user->username.' diblokir permanen.');
    }

    public function unban(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        if (($guard = $this->ownerOrSelfGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if (! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa mencabut blokir permanen.');
        }

        if (! $user->isBanned()) {
            return back()->with('error', $user->username.' tidak sedang diblokir permanen.');
        }

        $user->forceFill([
            'banned_at'         => null,
            'banned_reason'     => null,
            'is_suspended'      => false,
            'suspension_reason' => null,
            'suspended_until'   => null,
        ])->save();

        $audit->record(
            $request->user(),
            'user.unbanned',
            $user,
            ['banned_at' => true],
            ['banned_at' => null],
            $user->username.' tidak lagi diblokir permanen'
        );
        $security->record(SecurityLog::ACCOUNT_UNBANNED, $user);

        return back()->with('success', $user->username.' tidak lagi diblokir permanen.');
    }

    // -------------------------------------------------- sessions & password

    /** Terminate every active session of an account (Modul 2). */
    public function forceLogout(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        if (($guard = $this->ownerOrSelfGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        if (($guard = $this->staffPrivilegeGuard($request, $user)) !== null) {
            return back()->with('error', $guard);
        }

        $this->purgeSessions($user);

        $audit->record(
            $request->user(),
            'user.force_logout',
            $user,
            [],
            [],
            'Semua sesi aktif '.$user->username.' diakhiri paksa'
        );
        $security->record(SecurityLog::SESSION_FORCED, $user);

        return back()->with('success', 'Semua sesi '.$user->username.' diakhiri.');
    }

    /** Set a new password on the user's behalf (Modul 2). */
    public function resetPassword(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa mereset password pengguna.');
        }

        if ($user->isOwner()) {
            return back()->with('error', 'Password Super Admin dikelola lewat perintah sistem.');
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], ['password' => 'password baru']);

        $user->password = $data['password'];
        $user->save();

        // Standard hygiene after any password change: other sessions die.
        $this->purgeSessions($user);

        $audit->record(
            $request->user(),
            'user.password_reset',
            $user,
            [],
            [],
            'Password '.$user->username.' direset dari panel'
        );
        $security->record(SecurityLog::PASSWORD_RESET, $user);

        return back()->with('success', 'Password '.$user->username.' berhasil direset. Sampaikan password baru lewat kanal aman.');
    }

    // --------------------------------------------------- impersonation

    /**
     * Log in as a regular user to debug their exact view, with an audit trail
     * and a prominent "back" affordance. Every action taken while
     * impersonating is recorded against the impersonated account.
     */
    public function impersonate(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        $actor = $request->user();

        if (! $actor->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang bisa masuk sebagai pengguna lain.');
        }

        if ($actor->id === $user->id) {
            return back()->with('error', 'Kamu sudah masuk sebagai dirimu sendiri.');
        }

        if ($user->roleEnum() !== UserRole::User) {
            return back()->with('error', 'Hanya akun pengguna biasa yang bisa diperiksa dengan cara ini.');
        }

        if ($user->isBlocked()) {
            return back()->with('error', $user->username.' sedang diblokir — buka blokirnya dulu sebelum memeriksa.');
        }

        // The impersonated user already has a "Terakhir Login"; do not let this
        // administrative pass overwrite it — last_login_at is only touched by
        // real logins, so the directory stays truthful.
        $session = $request->session();
        $session->put('impersonator_id', $actor->id);
        $session->save();

        Auth::login($user);
        $session->regenerate();
        $session->put('selected_assets', []);

        $sessSlug = 'mrsess_'.\Illuminate\Support\Str::random(12);
        $session->put('mrsess', $sessSlug);
        \Illuminate\Support\Facades\URL::defaults(['sess' => $sessSlug]);

        $audit->record(
            $actor,
            'user.impersonated',
            $user,
            [],
            ['impersonator' => $actor->username],
            $actor->username.' masuk sebagai '.$user->username
        );
        $security->record(SecurityLog::IMPERSONATED, $user, 'success', $request->route()?->getName(), [
            'actor' => $actor->username,
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * End impersonation and restore the original superadmin session. Lives
     * outside the /admin group on purpose: while impersonating, the active
     * role is the target's, so the panel's role:admin gate would 404.
     */
    public function stopImpersonation(Request $request, AdminAudit $audit, SecurityLogger $security): RedirectResponse
    {
        $session = $request->session();
        $impersonatorId = $session->pull('impersonator_id');
        $target = $request->user();

        if ($impersonatorId === null) {
            return redirect()->route('dashboard');
        }

        $impersonator = User::find($impersonatorId);

        if (! $impersonator instanceof User) {
            // The original admin no longer exists (deleted meanwhile). There is
            // nobody to hand the session back to — sign out cleanly instead of
            // stranding the visitor in someone else's account.
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->route('login')->with('error', 'Sesi pemeriksaan berakhir karena admin asal sudah tidak ada.');
        }

        Auth::logout();
        $session->invalidate();
        $session->regenerateToken();

        $audit->record(
            $impersonator,
            'user.impersonation_ended',
            $target instanceof User ? $target : null,
            [],
            [],
            $impersonator->username.' kembali ke panel admin'
        );
        $security->record(SecurityLog::IMPERSONATION_END, $impersonator, 'success', $request->route()?->getName());

        Auth::login($impersonator);
        $session->regenerate();

        return redirect()->route('admin.users.index')
            ->with('success', 'Selesai memeriksa akun. Kamu kembali ke panel admin.');
    }

    // ------------------------------------------------------------- delete

    /**
     * Permanent GDPR-style deletion with two-step confirmation and an explicit
     * purge of every relation that the DB cascade does not reach.
     */
    public function destroy(Request $request, User $user, AdminAudit $audit, SecurityLogger $security): RedirectResponse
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

        $data = $request->validate([
            'confirm' => ['required', 'string'],
        ], [], ['confirm' => 'konfirmasi']);

        if ($data['confirm'] !== $user->username) {
            return back()->with('error', 'Ketik username dengan tepat untuk mengonfirmasi penghapusan.');
        }

        $name = $user->username;
        $label = $user->email;
        $id = $user->id;

        // Security record needs the row alive, so it is written before the
        // delete. The admin audit row (below) is written after, capturing the
        // identity in old_values — it is the only surviving trace.
        $security->record(SecurityLog::ACCOUNT_DELETED, $user);

        DB::transaction(function () use ($user, $id, $name, $label) {
            // No FK cascade reaches these two: sessions key by user_id without
            // a constraint, and login_attempts key by the typed identifier.
            DB::table('sessions')->where('user_id', $id)->delete();
            DB::table('login_attempts')
                ->where('identifier', $name)
                ->orWhere('identifier', mb_strtolower($label))
                ->delete();

            // Cascades to assets, categories, transactions, debts,
            // debt_payments, contacts, ai_chats, ai_settings,
            // telegram_settings and budget_settings — the GDPR relation list.
            $user->delete();
        });

        $audit->record(
            $request->user(),
            'user.deleted',
            null,
            ['username' => $name, 'email' => $label],
            [],
            'Pengguna '.$name.' ('.$label.') beserta seluruh datanya dihapus'
        );

        return back()->with('success', 'Pengguna '.$name.' beserta seluruh datanya dihapus.');
    }

    /**
     * Fetch recent transactions of a user for the admin quick-view modal.
     */
    public function userTransactions(User $user): \Illuminate\Http\JsonResponse
    {
        $transactions = $user->transactions()
            ->with(['asset', 'category', 'toAsset'])
            ->latest('date')
            ->latest('created_at')
            ->limit(30)
            ->get()
            ->map(fn ($t) => [
                'id'          => $t->id,
                'date'        => \App\Support\Tanggal::pendek($t->date),
                'type'        => $t->type,
                'amount'      => \App\Support\Money::rupiah($t->amount),
                'description' => $t->description ?: '-',
                'asset'       => $t->asset?->name ?? '—',
                'category'    => $t->category?->name ?? 'Tanpa kategori',
            ]);

        $totalIncome = (float) $user->transactions()->where('type', 'income')->sum('amount');
        $totalExpense = (float) $user->transactions()->where('type', 'expense')->sum('amount');
        $totalSaldo = (float) $user->assets()->sum('balance');

        return response()->json([
            'ok'           => true,
            'user'         => [
                'id'           => $user->id,
                'username'     => $user->username,
                'nama_lengkap' => $user->nama_lengkap,
                'total_saldo'  => \App\Support\Money::rupiah($totalSaldo),
                'total_income' => \App\Support\Money::rupiah($totalIncome),
                'total_expense'=> \App\Support\Money::rupiah($totalExpense),
                'trx_count'    => $user->transactions()->count(),
            ],
            'transactions' => $transactions,
        ]);
    }
}