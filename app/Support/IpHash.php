<?php

namespace App\Support;

/**
 * IP hashing for the visits table. SHA-256 of `APP_KEY|ip` so two deployments
 * cannot cross-correlate, and the stored value cannot be reversed into the
 * real address (the whole point of minimising personal data).
 */
final class IpHash
{
    public static function make(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        return hash('sha256', (string) config('app.key').'|'.$ip);
    }
}