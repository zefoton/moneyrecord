<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile Bot Protection Service.
 *
 * Mendukung mode Develop vs Production, rotasi kunci (Secret Key & Previous Secret Key),
 * serta fallback graceful saat mode develop atau pengujian.
 */
class TurnstileService
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    // Kunci uji resmi Cloudflare Turnstile
    public const DUMMY_SITEKEY_PASS            = '1x00000000000000000000AA';
    public const DUMMY_SECRET_PASS             = '1x0000000000000000000000000000000AA';
    public const DUMMY_SITEKEY_BLOCK           = '2x00000000000000000000AB';
    public const DUMMY_SECRET_BLOCK           = '2x0000000000000000000000000000000AA';
    public const DUMMY_SITEKEY_FORCE_CHALLENGE = '3x00000000000000000000FF';

    public function __construct(
        private readonly int $timeout = 8,
    ) {}

    /**
     * Apakah bot protection aktif.
     */
    public function isEnabled(): bool
    {
        $setting = Setting::get('turnstile.enabled');
        if ($setting !== null) {
            return (bool) $setting;
        }

        return (bool) config('services.turnstile.enabled', false)
            || (! empty(config('services.turnstile.secret_key')) && ! empty(config('services.turnstile.site_key')));
    }

    /**
     * Mode operasional: 'develop' atau 'production'.
     */
    public function getMode(): string
    {
        $mode = (string) Setting::get('turnstile.mode', config('services.turnstile.mode', 'develop'));
        return in_array($mode, ['develop', 'production'], true) ? $mode : 'develop';
    }

    public function isProduction(): bool
    {
        return $this->getMode() === 'production';
    }

    public function isDevelop(): bool
    {
        return $this->getMode() === 'develop';
    }

    /**
     * Dapatkan Site Key (Client Key) untuk dirender di frontend.
     */
    public function getSiteKey(): string
    {
        $siteKey = (string) Setting::get('turnstile.site_key', config('services.turnstile.site_key', ''));

        // Jika mode develop dan site key kosong, gunakan test sitekey Cloudflare yang selalu lolos
        if ($siteKey === '' && $this->isDevelop()) {
            return self::DUMMY_SITEKEY_PASS;
        }

        return $siteKey;
    }

    /**
     * Dapatkan Secret Key utama yang aktif.
     */
    public function getSecretKey(): string
    {
        $secretKey = (string) Setting::get('turnstile.secret_key', config('services.turnstile.secret_key', ''));

        if ($secretKey === '' && $this->isDevelop()) {
            return self::DUMMY_SECRET_PASS;
        }

        return $secretKey;
    }

    /**
     * Dapatkan Previous Secret Key untuk rotasi kunci zero-downtime.
     */
    public function getPreviousSecretKey(): ?string
    {
        $prev = Setting::get('turnstile.previous_secret_key', config('services.turnstile.previous_secret_key', ''));
        return ! empty($prev) ? (string) $prev : null;
    }

    public function isConfigured(): bool
    {
        return $this->getSecretKey() !== '';
    }

    /**
     * Verifikasi token Turnstile dari request form pengguna.
     *
     * @return array{success: bool, message: string, key_used?: string}
     */
    public function verify(?string $token, ?string $remoteIp = null): array
    {
        // 1. Jika dinonaktifkan oleh superadmin, langsung izinkan
        if (! $this->isEnabled()) {
            return ['success' => true, 'message' => 'Bot protection dinonaktifkan.'];
        }

        // 2. Mode Develop: jika token kosong / di-skip, izinkan lewat
        if ($this->isDevelop()) {
            if (blank($token) || in_array($token, ['dev-skip', 'mock-token', 'skip'], true)) {
                return ['success' => true, 'message' => 'Mode develop: verifikasi keamanan dilewati.'];
            }
        }

        // 3. Jika token kosong pada mode production, wajib tolak
        if (blank($token)) {
            return [
                'success' => false,
                'message' => 'Verifikasi keamanan bot (Cloudflare Turnstile) belum dilakukan. Silakan selesaikan tantangan.',
            ];
        }

        $secret = $this->getSecretKey();
        $prevSecret = $this->getPreviousSecretKey();

        // 4. Uji dengan Secret Key Utama
        $result = $this->queryCloudflare($secret, $token, $remoteIp);
        if ($result['success']) {
            return ['success' => true, 'message' => 'OK', 'key_used' => 'primary'];
        }

        // 5. Jika gagal dan ada Previous Secret Key, coba verifikasi ulang (rotasi kunci)
        if (! empty($prevSecret)) {
            $prevResult = $this->queryCloudflare($prevSecret, $token, $remoteIp);
            if ($prevResult['success']) {
                Log::info('Turnstile diverifikasi menggunakan Previous Secret Key (rotasi aktif).', [
                    'ip' => $remoteIp,
                ]);

                return ['success' => true, 'message' => 'OK', 'key_used' => 'previous'];
            }
        }

        // 6. Jika gagal pada mode develop, izinkan skip dan catat di log
        if ($this->isDevelop()) {
            Log::warning('Turnstile verifikasi tidak lolos di mode develop, namun dilewati.', [
                'result' => $result,
                'token' => substr($token, 0, 15) . '...',
            ]);

            return ['success' => true, 'message' => 'Mode develop: verifikasi ditoleransi.'];
        }

        // 7. Mode Production gagal: tolak request
        $codes = $result['codes'] ?? [];
        Log::info('Turnstile verifikasi ditolak di production.', ['codes' => $codes, 'ip' => $remoteIp]);

        return [
            'success' => false,
            'message' => $this->friendlyError($codes),
        ];
    }

    /**
     * Panggil API verifikasi Cloudflare Turnstile v0.
     *
     * @return array{success: bool, network_error: bool, codes: list<string>, hostname?: string, challenge_ts?: string, raw?: array<string, mixed>}
     */
    public function queryCloudflare(string $secret, string $token, ?string $remoteIp = null): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->asForm()
                ->post(self::VERIFY_URL, array_filter([
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]));
        } catch (ConnectionException $e) {
            Log::warning('Turnstile API tidak dapat dihubungi.', ['error' => $e->getMessage()]);

            return [
                'success'       => false,
                'network_error' => true,
                'codes'         => ['network-error'],
                'message'       => 'Layanan Cloudflare tidak dapat dihubungi.',
                'raw'           => [],
            ];
        }

        $data = $response->json();
        if (! is_array($data)) {
            return [
                'success'       => false,
                'network_error' => false,
                'codes'         => ['invalid-response-format'],
                'message'       => 'Respon dari Cloudflare tidak berformat JSON valid.',
                'raw'           => [],
            ];
        }

        $success = (bool) ($data['success'] ?? false);
        $codes = $data['error-codes'] ?? [];

        return [
            'success'       => $success,
            'network_error' => false,
            'codes'         => is_array($codes) ? $codes : [],
            'hostname'      => $data['hostname'] ?? null,
            'challenge_ts'  => $data['challenge_ts'] ?? null,
            'raw'           => $data,
        ];
    }

    /**
     * Terjemahkan kode error Cloudflare Turnstile menjadi pesan ramah pengguna.
     *
     * @param  list<string>  $codes
     */
    public function friendlyError(array $codes): string
    {
        return match (true) {
            in_array('timeout-or-duplicate', $codes, true)
                => 'Verifikasi keamanan telah kedaluwarsa atau sudah digunakan. Silakan centang ulang.',
            in_array('invalid-input-response', $codes, true)
                => 'Tantangan keamanan tidak valid atau salah. Silakan coba kembali.',
            in_array('invalid-input-secret', $codes, true)
                => 'Konfigurasi Secret Key sistem tidak valid. Hubungi administrator.',
            in_array('missing-input-response', $codes, true)
                => 'Harap selesaikan verifikasi keamanan sebelum melanjutkan.',
            in_array('network-error', $codes, true)
                => 'Gagal menghubungi server verifikasi. Periksa koneksi internet Anda.',
            $codes !== []
                => 'Verifikasi keamanan gagal (' . implode(', ', $codes) . '). Silakan coba beberapa saat lagi.',
            default
                => 'Verifikasi bot gagal. Silakan muat ulang halaman dan coba lagi.',
        };
    }
}
