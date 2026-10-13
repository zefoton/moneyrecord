<?php

namespace App\Services;

/**
 * Free ip-api.com lookup (no key). Callers cache the result per hashed IP and
 * never surface failures: analytics geography is best-effort.
 */
final class IpApiCountryResolver implements CountryResolver
{
    public function resolve(string $ip): ?string
    {
        $url = 'http://ip-api.com/json/'.$ip.'?fields=status,countryCode&lang=id';

        try {
            $context = stream_context_create([
                'http' => ['timeout' => 2, 'ignore_errors' => true],
                'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
            ]);

            $body = @file_get_contents($url, false, $context);

            if ($body === false) {
                return null;
            }

            $data = json_decode($body, true);

            if (($data['status'] ?? 'fail') !== 'success' || ! isset($data['countryCode'])) {
                return null;
            }

            return mb_strtoupper(substr((string) $data['countryCode'], 0, 2));
        } catch (\Throwable) {
            return null;
        }
    }
}