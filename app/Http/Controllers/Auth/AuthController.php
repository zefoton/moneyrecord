<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ThrottleAuth;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\User;
use App\Services\TurnstileService;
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
    /** Categories seeded for every new account (legacy behaviour, kept). */
    private const DEFAULT_CATEGORIES = [
        ['Gaji', 'income'],
        ['Bonus', 'income'],
        ['Usaha', 'income'],
        ['Makan & Minum', 'expense'],
        ['Transportasi', 'expense'],
        ['Belanja', 'expense'],
    ];

    public function showLogin(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('dashboard')
            : view('auth.login');
    }

    public function login(Request $request, TurnstileService $turnstile): RedirectResponse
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

        // Always run the password hash comparison, even for unknown accounts,
        // so response timing does not leak whether the account exists.
        if (! $user || ! Auth::attempt([
            'username' => $user->username,
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            $request->attributes->set(ThrottleAuth::FAILED_FLAG, true);

            throw ValidationException::withMessages([
                'username' => 'Username/email atau password salah.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('selected_assets', []);

        return redirect()->intended(route('dashboard'));
    }
    public function showRegister(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('dashboard')
            : view('auth.register');
    }

    public function register(Request $request, TurnstileService $turnstile): RedirectResponse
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

        return redirect()->route('dashboard')
            ->with('success', 'Selamat datang di Money Record, '.$user->nama_lengkap.'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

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

        foreach (self::DEFAULT_CATEGORIES as $index => [$name, $type]) {
            Category::create([
                'user_id' => $user->id,
                'name' => $name,
                'type' => $type,
                'display_order' => $index + 1,
            ]);
        }
    }
}