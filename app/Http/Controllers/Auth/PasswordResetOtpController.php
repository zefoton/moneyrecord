<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\SecurityLog;
use App\Models\User;
use App\Services\MailService;
use App\Services\SecurityLogger;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetOtpController extends Controller
{
    public function __construct(
        private readonly MailService $mailService,
        private readonly SecurityLogger $securityLogger,
    ) {}

    public function showRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', app()->environment('testing') ? 'email:rfc' : 'email:rfc,dns', 'max:191'],
        ], [], [
            'email' => 'alamat email',
        ]);

        $captcha = $turnstile->verify($request->input('cf-turnstile-response'), $request->ip());

        if (! $captcha['success']) {
            throw ValidationException::withMessages(['turnstile' => $captcha['message']]);
        }

        $email = mb_strtolower(trim($data['email']));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Email ini tidak terdaftar di sistem kami.',
            ]);
        }

        if ($user->isBlocked()) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini sedang dinonaktifkan atau diblokir. Hubungi administrator.',
            ]);
        }

        $code = EmailOtp::generate($email, EmailOtp::ACTION_PASSWORD_RESET);

        $bodyHtml = '<p>Halo, <strong>'.e($user->nama_lengkap).'</strong>.</p>'
            .'<p>Kami menerima permintaan untuk mengatur ulang kata sandi (password) akun Money Record kamu.</p>'
            .'<div style="margin:24px 0;padding:16px;background:#f3f4f6;border-radius:8px;text-align:center;">'
            .'<p style="margin:0 0 6px;font-size:13px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;">Kode OTP Reset Password</p>'
            .'<p style="margin:0;font-size:32px;font-weight:700;letter-spacing:6px;color:#2563eb;">'.$code.'</p>'
            .'</div>'
            .'<p style="font-size:13px;color:#6b7280;">Kode ini berlaku selama 10 menit. Jangan berikan kode ini kepada siapa pun.</p>'
            .'<p style="font-size:13px;color:#6b7280;">Jika kamu tidak merasa meminta reset password, abaikan email ini.</p>';

        $this->mailService->send(
            recipient: $email,
            subject: 'Kode OTP Reset Password — Money Record',
            bodyHtml: $bodyHtml,
            userId: $user->id,
            template: 'password_reset_otp'
        );

        $request->session()->put('reset_password_email', $email);

        return redirect()->route('password.otp')
            ->with('success', 'Kode OTP 6-digit telah dikirim ke email '.$email.'.');
    }

    public function showOtpForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('reset_password_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        return view('auth.forgot-password-otp', [
            'email' => $email,
        ]);
    }

    public function verifyOtp(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $email = $request->session()->get('reset_password_email');
        if (! $email) {
            return redirect()->route('password.request');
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

        $otpRecord = EmailOtp::verify($email, EmailOtp::ACTION_PASSWORD_RESET, $data['otp']);

        if (! $otpRecord) {
            throw ValidationException::withMessages([
                'otp' => 'Kode OTP salah atau sudah kadaluarsa. Silakan periksa kembali atau minta kode baru.',
            ]);
        }

        // OTP valid: mark verified in session and delete OTP record to prevent reuse
        $otpRecord->delete();
        $request->session()->put('reset_password_verified', true);

        return redirect()->route('password.reset.form')
            ->with('success', 'Kode OTP terverifikasi. Silakan masukkan password baru kamu.');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('reset_password_email');
        $verified = $request->session()->get('reset_password_verified');

        if (! $email || ! $verified) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password', [
            'email' => $email,
        ]);
    }

    public function updatePassword(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $email = $request->session()->get('reset_password_email');
        $verified = $request->session()->get('reset_password_verified');

        if (! $email || ! $verified) {
            return redirect()->route('password.request');
        }

        $captcha = $turnstile->verify($request->input('cf-turnstile-response'), $request->ip());

        if (! $captcha['success']) {
            throw ValidationException::withMessages(['turnstile' => $captcha['message']]);
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min'       => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = User::query()->where('email', $email)->firstOrFail();
        $user->forceFill([
            'password' => Hash::make($data['password']),
        ])->save();

        // Purge any existing database sessions for this user
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->securityLogger->record(
            SecurityLog::PASSWORD_RESET,
            $user,
            'success',
            'password.reset',
            ['method' => 'otp']
        );

        // Clear session flags and rotate CSRF token
        $request->session()->forget(['reset_password_email', 'reset_password_verified']);
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Password berhasil diubah. Silakan masuk menggunakan password baru kamu.');
    }
}
