<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile verification.
 *
 * Failure policy is "fail closed" for the captcha verdict, but a *network*
 * problem talking to Cloudflare is treated as pass-through with a logged
 * warning. Rationale: locking every user out because Cloudflare is briefly
 * unreachable is a worse outcome than the bot traffic we would let through for
 * the same few seconds. The login rate limiter still applies either way.
 */
class TurnstileService
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private readonly string $secret = '',
        private readonly int $timeout = 8,
    ) {}

    public function isConfigured(): bool
    {
        return $this->secret !== '';
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function verify(?string $token, ?string $remoteIp = null): array
    {
        if (! $this->isConfigured()) {
            // Dev / self-hosted: no captcha configured, so nothing to verify.
            return ['success' => true, 'message' => 'Captcha tidak dikonfigurasi.'];
        }

        if (blank($token)) {
            return ['success' => false, 'message' => 'Verifikasi keamanan belum dilakukan.'];
        }

        try {
            $response = Http::timeout($this->timeout)
                ->asForm()
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => $this->secret,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]));
        } catch (ConnectionException $e) {
            Log::warning('Turnstile tidak dapat dihubungi.', ['error' => $e->getMessage()]);

            return [
                'success' => true,
                'message' => 'Verifikasi keamanan dilewati karena layanan sedang tidak tersedia.',
            ];
        }

        $data = $response->json();

        $success = (bool) ($data['success'] ?? false);

        if (! $success) {
            $codes = $data['error-codes'] ?? [];
            Log::info('Turnstile ditolak.', ['codes' => $codes]);

            return [
                'success' => false,
                'message' => $this->friendlyError(is_array($codes) ? $codes : []),
            ];
        }

        return ['success' => true, 'message' => 'OK'];
    }

    /**
     * @param  list<string>  $codes
     */
    private function friendlyError(array $codes): string
    {
        return match (true) {
            in_array('timeout-or-duplicate', $codes, true)
                => 'Verifikasi keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            in_array('invalid-input-response', $codes, true)
                => 'Verifikasi keamanan tidak valid. Silakan centang ulang.',
            $codes !== []
                => 'Verifikasi keamanan gagal. Coba lagi beberapa saat.',
            default
                => 'Verifikasi keamanan gagal. Silakan refresh halaman dan coba lagi.',
        };
    }
}