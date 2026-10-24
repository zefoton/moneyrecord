<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Service pembuat dan verifikator Token/JWT untuk komunikasi Mobile API.
 * Menggunakan HMAC-SHA256 dengan secret APP_KEY Laravel yang kuat dan standar JSON Web Token.
 */
class JwtService
{
    /**
     * Generate JWT Token untuk User.
     *
     * @param User $user
     * @param int $ttlDays Masa berlaku dalam hari (default 30 hari)
     * @return string
     */
    public function generateToken(User $user, int $ttlDays = 30): string
    {
        $issuedAt = time();
        $expire = $issuedAt + ($ttlDays * 86400);

        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256',
        ];

        $payload = [
            'iss' => config('app.url', 'moneyrecord.app'),
            'sub' => $user->id,
            'role' => $user->role instanceof \App\Models\UserRole ? $user->role->value : $user->role,
            'iat' => $issuedAt,
            'exp' => $expire,
            'jti' => (string) Str::uuid(),
        ];

        $base64UrlHeader = $this->base64UrlEncode(json_encode($header));
        $base64UrlPayload = $this->base64UrlEncode(json_encode($payload));

        $signature = hash_hmac(
            'sha256',
            $base64UrlHeader . "." . $base64UrlPayload,
            config('app.key'),
            true
        );

        $base64UrlSignature = $this->base64UrlEncode($signature);

        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    /**
     * Verifikasi JWT dan kembalikan payload jika valid.
     *
     * @param string $token
     * @return array|null
     */
    public function verifyToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        $expectedSignature = hash_hmac(
            'sha256',
            $headerB64 . "." . $payloadB64,
            config('app.key'),
            true
        );

        if (!hash_equals($expectedSignature, $this->base64UrlDecode($signatureB64))) {
            return null; // Tanda tangan tidak cocok
        }

        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if (!$payload || !isset($payload['exp']) || !isset($payload['sub'])) {
            return null;
        }

        if (time() >= $payload['exp']) {
            return null; // Token kedaluwarsa
        }

        return $payload;
    }

    private function base64UrlEncode(string $data): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    private function base64UrlDecode(string $data): string
    {
        $b64 = str_replace(['-', '_'], ['+', '/'], $data);
        $remainder = strlen($b64) % 4;
        if ($remainder) {
            $b64 .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode($b64);
    }
}
