<?php

namespace App\Http\Controllers;

use App\Models\MobileWebSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MobileWebSessionController extends Controller
{
    /**
     * Menangani transisi sesi terautentikasi dari aplikasi mobile ke portal web.
     * Pola URL: /mrmobsess_{token}/{targetPath?}
     */
    public function consumeSession(Request $request, string $token, ?string $targetPath = null)
    {
        $fullToken = str_starts_with($token, 'mrmobsess_') ? $token : 'mrmobsess_' . $token;

        $rawToken = str_replace('mrmobsess_', '', $token);
        $fullToken = 'mrmobsess_' . $rawToken;

        $session = MobileWebSession::with('user')
            ->where(function ($q) use ($fullToken, $rawToken, $token) {
                $q->where('token', $fullToken)
                  ->orWhere('token', $rawToken)
                  ->orWhere('token', $token);
            })
            ->first();

        // Jika token tidak ada atau sudah kedaluwarsa, arahkan ke login
        if (! $session || $session->isExpired()) {
            return redirect()->route('login')->with(
                'error',
                'Sesi dari aplikasi mobile tidak valid atau telah kedaluwarsa. Silakan masuk ke akun Anda.'
            );
        }

        $user = $session->user;
        if (! $user) {
            return redirect()->route('login')->with(
                'error',
                'Akun pengguna tidak ditemukan. Silakan login kembali.'
            );
        }

        // Cek status banned atau suspended
        if (method_exists($user, 'isBanned') && $user->isBanned()) {
            return redirect()->route('login')->with('error', 'Akun Anda sedang dinonaktifkan.');
        }

        // Autentikasi sesi web pengguna
        Auth::login($user);
        $request->session()->regenerate();

        // Update statistik sesi
        $session->increment('hits');
        if (! $session->used_at) {
            $session->used_at = now();
        }
        $session->ip_address = $request->ip();
        $session->user_agent = $request->userAgent();
        $session->save();

        // Sinkronisasi target path agar tidak merespons 404
        $rawPath = $targetPath ?: $session->target_path ?: 'dashboard';
        $parts = explode('?', $rawPath, 2);
        $pathOnly = trim($parts[0], '/');
        
        // Gabungkan query string dari URL dan request
        $incomingQuery = $request->getQueryString();
        $pathQuery = $parts[1] ?? '';
        $finalQuery = $incomingQuery ?: $pathQuery;
        parse_str($finalQuery, $queryParams);

        // Routing cerdas / normalisasi rute
        if (in_array($pathOnly, ['setting', 'settings', 'pengaturan'])) {
            $tab = $queryParams['tab'] ?? null;
            if ($tab === 'ai') {
                return redirect()->route('settings.ai');
            } elseif ($tab === 'telegram') {
                return redirect()->route('settings.telegram');
            }
            return redirect()->route('settings.index');
        }

        if (in_array($pathOnly, ['setting/ai', 'settings/ai'])) {
            return redirect()->route('settings.ai');
        }

        if (in_array($pathOnly, ['setting/telegram', 'settings/telegram'])) {
            return redirect()->route('settings.telegram');
        }

        if (in_array($pathOnly, ['profile', 'profil'])) {
            return redirect()->route('profile');
        }

        if (in_array($pathOnly, ['shared', 'shared-books', 'catat-bersama'])) {
            return redirect()->route('shared.index');
        }

        if (in_array($pathOnly, ['dashboard', 'home', ''])) {
            return redirect()->route('dashboard');
        }

        // Jika rute spesifik lainnya, redirect dengan query param
        $destination = '/' . $pathOnly . ($finalQuery ? '?' . $finalQuery : '');
        return redirect($destination);
    }
}