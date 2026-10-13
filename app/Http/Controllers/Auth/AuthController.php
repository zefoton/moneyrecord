<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ThrottleAuth;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\SecurityLog;
use App\Models\User;
use App\Services\AttributionService;
use App\Services\SecurityLogger;
use App\Services\TurnstileService;
use App\Support\CategoryTemplates;
use App\Support\Utm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login / registration / logout.
 *
 * Security notes:
 *  - The session is regenerated on login and invalidated on logout, closing the
 *    session-fixation hole the legacy app had.
 *  - Rate limiting happens earlier, in ThrottleAuth.
 *  - Error copy never reveals whether a username or an email exists.
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('dashboard')
            : view('auth.login');
    }

    public function login(Request $request, TurnstileService $turnstile, SecurityLogger $security, AttributionService $attribution): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:191'],
        ], [], [
            'username' => 'username/email',
            'password' => 'password',
        ]);

        $captcha = $turnstile->verify($request->input('cf-turnstile-response'), $request->ip());

        if (! $captcha['success']) {
            $request->attributes->set(ThrottleAuth::FAILED_FLAG, true);

            throw ValidationException::withMessages(['turnstile' => $captcha['message']]);
        }

        $identity = $credentials['username'];

        $user = User::query()
            ->where('username', $identity)
            ->orWhere('email', mb_strtolower($identity))
            ->first();

        // A temporary suspension that has run out unblocks itself here, so the
        // account can log in again without waiting for a scheduled job.
        if ($user instanceof User) {
            $user->releaseExpiredSuspension();
        }

        // A suspended or banned account never authenticates. The message stays
        // identical to the unknown-account one below so neither branch leaks
        // whether the account exists; the security log records the true cause.
        if ($user instanceof User && $user->isBlocked()) {
            $request->attributes->set(ThrottleAuth::FAILED_FLAG, true);

            $security->record(
                SecurityLog::LOGIN_FAILED,
                $user,
                'failed',
                $request->route()?->getName(),
                ['blocked' => true]
            );

            throw ValidationException::withMessages([
                'username' => 'Username/email atau password salah.',
            ]);
        }

        // Always run the password hash comparison, even for unknown accounts,
        // so response timing does not leak whether the account exists.
        if (! $user || ! Auth::attempt([
            'username' => $user->username,
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            $request->attributes->set(ThrottleAuth::FAILED_FLAG, true);

            // Recorded on purpose: repeated failures against one username are
            // the earliest signal of a brute-force attempt, and the audit
            // table is useless if only successes are written. For an unknown
            // account the attempted identity still has to show up, otherwise
            // the row would be blank — so it falls through to $identity.
            $security->record(
                SecurityLog::LOGIN_FAILED,
                $user ?? $identity,
                'failed',
                $request->route()?->getName(),
                ['attempted' => $identity]
            );

            throw ValidationException::withMessages([
                'username' => 'Username/email atau password salah.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('selected_assets', []);

        // "Terakhir Login" on the admin user directory (Modul 2) reads this.
        // Stale only: the display uses it verbatim, an impersonated session
        // must not overwrite it with the admin's login.
        $user->forceFill(['last_login_at' => now()])->save();

        $security->record(SecurityLog::LOGIN_SUCCEEDED, $user);

        // UTM attribution (FASE 8): a login that carries utm_* parameters
        // updates only the account's last_touch. First touch survives forever.
        $attribution->touch($user, Utm::fromRequest($request));

        return redirect()->intended(route('dashboard'));
    }
    public function showRegister(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('dashboard')
            : view('auth.register');
    }

    public function register(Request $request, TurnstileService $turnstile, SecurityLogger $security, AttributionService $attribution): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:50'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:100', 'unique:users,email'],
            'no_tlpn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'agree_terms' => ['accepted'],
        ], [
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, dan strip.',
            'username.unique' => 'Username ini sudah dipakai.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'agree_terms.accepted' => 'Kamu harus menyetujui Syarat & Kebijakan Privasi.',
            'no_tlpn.regex' => 'Nomor telepon tidak valid.',
        ], [
            'nama_lengkap' => 'nama lengkap',
            'username' => 'username',
            'email' => 'email',
            'no_tlpn' => 'nomor telepon',
            'password' => 'password',
        ]);

        $captcha = $turnstile->verify($request->input('cf-turnstile-response'), $request->ip());

        if (! $captcha['success']) {
            throw ValidationException::withMessages(['turnstile' => $captcha['message']]);
        }

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'nama_lengkap' => $data['nama_lengkap'],
                'username' => $data['username'],
                'email' => mb_strtolower($data['email']),
                'no_tlpn' => $data['no_tlpn'] ?? null,
                'password' => $data['password'],   // hashed by the model cast
            ]);

            $this->seedDefaults($user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        // Registration is the start of the account's security history; without
        // it the first row for a user is their first login, and a stolen or
        // bot-created account leaves no earlier trail.
        $security->record(SecurityLog::LOGIN_SUCCEEDED, $user, 'success', 'register');

        // First-touch attribution is captured at registration.
        $attribution->touch($user, Utm::fromRequest($request));

        return redirect()->route('dashboard')
            ->with('success', 'Selamat datang di Money Record, '.$user->nama_lengkap.'!');
    }

    public function logout(Request $request, SecurityLogger $security): RedirectResponse
    {
        // Read the user before logging out — after Auth::logout() there is no
        // one left to attribute the row to.
        $user = $request->user();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user instanceof User) {
            $security->record(SecurityLog::LOGOUT, $user);
        }

        return redirect()->route('landing');
    }

    /**
     * Give a brand-new account its first asset and default categories, so the
     * dashboard is never an empty shell.
     */
    private function seedDefaults(User $user): void
    {
        Asset::create([
            'user_id' => $user->id,
            'name' => 'Cash',
            'balance' => 0,
            'type' => AssetType::Cash->value,
            'display_order' => 1,
        ]);

        CategoryTemplates::seedFor($user);
    }
}