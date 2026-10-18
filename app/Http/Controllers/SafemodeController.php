<?php

namespace App\Http\Controllers;

use App\Models\SecurityLog;
use App\Models\User;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SafemodeController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // If not authenticated or not admin, show safemode login form
        if (! $user || (! $user->isAdmin() && ! $user->isSuperAdmin())) {
            return view('auth.safemode', [
                'isDown' => app()->isDownForMaintenance(),
            ]);
        }

        // Authenticated admin: show safemode dashboard with ONLY "Nonaktifkan Mode Pemeliharaan"
        return view('admin.safemode', [
            'isDown' => app()->isDownForMaintenance(),
            'user' => $user,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:191'],
        ]);

        $identity = $credentials['username'];
        $user = User::query()
            ->where('username', $identity)
            ->orWhere('email', mb_strtolower($identity))
            ->first();

        if (! $user || (! $user->isAdmin() && ! $user->isSuperAdmin())) {
            $request->attributes->set(\App\Http\Middleware\ThrottleAuth::FAILED_FLAG, true);

            $this->security->record(
                SecurityLog::LOGIN_FAILED,
                $user ?? $identity,
                'failed',
                'safemode.login',
                ['attempted' => $identity, 'safemode' => true]
            );

            throw ValidationException::withMessages([
                'username' => 'Akses ditolak. Hanya akun Administrator yang dapat login safemode.',
            ]);
        }

        $user->releaseExpiredSuspension();

        if ($user->isBlocked() && ! $user->isOwner()) {
            $request->attributes->set(\App\Http\Middleware\ThrottleAuth::FAILED_FLAG, true);

            $this->security->record(
                SecurityLog::LOGIN_FAILED,
                $user,
                'failed',
                'safemode.login',
                ['blocked' => true, 'safemode' => true]
            );

            throw ValidationException::withMessages([
                'username' => 'Username/email atau password salah.',
            ]);
        }

        if (! Auth::attempt([
            'username' => $user->username,
            'password' => $credentials['password'],
        ])) {
            $request->attributes->set(\App\Http\Middleware\ThrottleAuth::FAILED_FLAG, true);

            $this->security->record(
                SecurityLog::LOGIN_FAILED,
                $user,
                'failed',
                'safemode.login',
                ['safemode' => true]
            );

            throw ValidationException::withMessages([
                'username' => 'Username/email atau password salah.',
            ]);
        }

        $request->session()->regenerate();
        $this->security->record(SecurityLog::LOGIN_SUCCEEDED, $user, 'success', 'safemode.login');

        return redirect()->route('safemode.index');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && ! $user->isSuperAdmin())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        try {
            Artisan::call('up');
        } catch (\Throwable $e) {
            // Ignore if up fails or already up
        }

        $this->audit->record($user, 'system.maintenance.disabled_safemode', null, [], [], 'Mode pemeliharaan dinonaktifkan via safemode /adm_001');
        $this->security->fromRequest('system.maintenance.disabled_safemode');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Mode pemeliharaan berhasil dinonaktifkan. Aplikasi telah normal kembali, silakan login.');
    }
}
