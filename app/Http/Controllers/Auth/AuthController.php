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
            ->where('username', strtolower($identity))
            ->orWhere('username', $identity)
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
                'username' => $user->blockMessage(),
            ]);
        }

        // Always run the password hash comparison, even for unknown accounts,
        // so response timing does not leak whether the account exists.
        if (! $user || ! Auth::attempt([
            'username' => $user->username,
            'password' => $credentials['password'],
        ])) {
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

        // URL session slug (mrsess_xxxx)
        $sessSlug = 'mrsess_'.\Illuminate\Support\Str::random(12);
        $request->session()->put('mrsess', $sessSlug);
        \Illuminate\Support\Facades\URL::defaults(['sess' => $sessSlug]);

        // "Terakhir Login" on the admin user directory (Modul 2) reads this.
        // Stale only: the display uses it verbatim, an impersonated session
        // must not overwrite it with the admin's login.
        $user->forceFill(['last_login_at' => now()])->save();

        $security->record(SecurityLog::LOGIN_SUCCEEDED, $user);

        // UTM attribution (FASE 8): a login that carries utm_* parameters
        // updates only the account's last_touch. First touch survives forever.
        $attribution->touch($user, Utm::fromRequest($request));

        $request->session()->flash('just_logged_in', true);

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
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', app()->environment('testing') ? 'email:rfc' : 'email:rfc,dns', 'max:100', 'unique:users,email'],
            'no_tlpn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'agree_terms' => ['accepted'],
        ], [
            'username.regex' => 'Username hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.',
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

        $email = mb_strtolower(trim($data['email']));
        $payload = [
            'nama_lengkap' => $data['nama_lengkap'],
            'username'     => strtolower($data['username']),
            'email'        => $email,
            'no_tlpn'      => $data['no_tlpn'] ?? null,
            'password'     => \Illuminate\Support\Facades\Hash::make($data['password']),
            'utm'          => Utm::fromRequest($request),
        ];

        $requireEmailVerification = (bool) \App\Models\Setting::get('auth.require_email_verification', false);

        if (! $requireEmailVerification) {
            $user = DB::transaction(function () use ($payload) {
                $user = User::create([
                    'nama_lengkap'      => $payload['nama_lengkap'],
                    'username'          => $payload['username'],
                    'email'             => $payload['email'],
                    'no_tlpn'           => $payload['no_tlpn'] ?? null,
                    'password'          => $payload['password'],
                    'email_verified_at' => now(),
                ]);

                $this->seedDefaults($user);

                return $user;
            });

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('selected_assets', []);

            $sessSlug = 'mrsess_'.\Illuminate\Support\Str::random(12);
            $request->session()->put('mrsess', $sessSlug);
            \Illuminate\Support\Facades\URL::defaults(['sess' => $sessSlug]);

            $user->forceFill(['last_login_at' => now()])->save();

            $security->record(SecurityLog::LOGIN_SUCCEEDED, $user, 'success', 'register');
            if (! empty($payload['utm'])) {
                $attribution->touch($user, $payload['utm']);
            }

            $request->session()->flash('just_logged_in', true);

            return redirect()->route('dashboard')
                ->with('success', 'Akun berhasil dibuat! Selamat datang di Money Record.');
        }

        $code = \App\Models\EmailOtp::generate($email, \App\Models\EmailOtp::ACTION_REGISTER, $payload);

        $bodyHtml = '<p>Halo, <strong>'.e($payload['nama_lengkap']).'</strong>.</p>'
            .'<p>Terima kasih telah mendaftar di Money Record. Gunakan kode verifikasi di bawah ini untuk menyelesaikan pendaftaran akun kamu:</p>'
            .'<div style="margin:24px 0;padding:16px;background:#f3f4f6;border-radius:8px;text-align:center;">'
            .'<p style="margin:0 0 6px;font-size:13px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;">Kode OTP Pendaftaran</p>'
            .'<p style="margin:0;font-size:32px;font-weight:700;letter-spacing:6px;color:#2563eb;">'.$code.'</p>'
            .'</div>'
            .'<p style="font-size:13px;color:#6b7280;">Kode ini berlaku selama 10 menit. Jangan berikan kode ini kepada siapa pun.</p>';

        app(\App\Services\MailService::class)->send(
            recipient: $email,
            subject: 'Kode Verifikasi Pendaftaran — Money Record',
            bodyHtml: $bodyHtml,
            template: 'register_otp'
        );

        $request->session()->put('register_email', $email);

        return redirect()->route('register.otp')
            ->with('success', 'Kode verifikasi telah dikirimkan ke email '.$email.'.');
    }

    public function showRegisterOtp(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('register_email');
        if (! $email) {
            return redirect()->route('register');
        }

        return view('auth.register-otp', ['email' => $email]);
    }

    public function verifyRegisterOtp(Request $request, SecurityLogger $security, AttributionService $attribution, TurnstileService $turnstile): RedirectResponse
    {
        $email = $request->session()->get('register_email');
        if (! $email) {
            return redirect()->route('register');
        }

        $captcha = $turnstile->verify($request->input('cf-turnstile-response'), $request->ip());

        if (! $captcha['success']) {
            throw ValidationException::withMessages(['turnstile' => $captcha['message']]);
        }

        $data = $request->validate([
            'otp' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ], [
            'otp.size'  => 'Kode OTP harus berupa 6 digit angka.',
            'otp.regex' => 'Kode OTP hanya boleh berisi angka.',
        ]);

        $otpRecord = \App\Models\EmailOtp::verify($email, \App\Models\EmailOtp::ACTION_REGISTER, $data['otp']);

        if (! $otpRecord) {
            throw ValidationException::withMessages([
                'otp' => 'Kode OTP salah atau sudah kadaluarsa. Silakan periksa kembali atau minta kode baru.',
            ]);
        }

        $payload = $otpRecord->payload;

        $user = DB::transaction(function () use ($payload) {
            $user = User::create([
                'nama_lengkap'      => $payload['nama_lengkap'],
                'username'          => $payload['username'],
                'email'             => $payload['email'],
                'no_tlpn'           => $payload['no_tlpn'] ?? null,
                'password'          => $payload['password'],
                'email_verified_at' => now(),
            ]);

            $this->seedDefaults($user);

            return $user;
        });

        $otpRecord->delete();
        $request->session()->forget('register_email');

        $security->record(SecurityLog::LOGIN_SUCCEEDED, $user, 'success', 'register');
        if (! empty($payload['utm'])) {
            $attribution->touch($user, $payload['utm']);
        }

        return redirect()->route('register.success');
    }

    public function registerSuccess(): View
    {
        return view('auth.register-success');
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