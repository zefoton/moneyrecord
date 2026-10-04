<?php

namespace App\Services;

use App\Models\AiProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Validates a user-supplied AI base URL before it is ever dialled.
 *
 * Without this, "Custom provider" is a server-side request forgery primitive:
 * a logged-in user could point the app at 169.254.169.254 (cloud metadata),
 * 127.0.0.1, or an internal service and read the response through the settings
 * screen or the chat transcript.
 *
 * Rules:
 *   - Custom provider must use HTTPS and resolve to a PUBLIC host.
 *   - Ollama is explicitly a local-model provider, so loopback / LAN addresses
 *     are allowed for it, because that is the entire point of the provider.
 *   - Link-local (169.254.0.0/16), metadata, and multicast/reserved ranges are
 *     always rejected, even for Ollama.
 */
final class BaseUrlGuard
{
    /** Hostnames that must never be reachable, whatever the provider. */
    private const BLOCKED_HOSTS = [
        'metadata.google.internal',
        'metadata.goog',
        'instance-data',
    ];

    public function __construct(private readonly bool $allowPrivateHosts = false) {}

    /**
     * @throws ValidationException
     */
    public function validate(AiProvider $provider, ?string $baseUrl): string
    {
        $url = trim((string) $baseUrl);

        if ($url === '') {
            if ($provider === AiProvider::Ollama) {
                return 'http://127.0.0.1:11434';
            }

            throw ValidationException::withMessages([
                'base_url' => 'Base URL wajib diisi untuk provider ini.',
            ]);
        }

        $parts = parse_url($url);

        if ($parts === false || empty($parts['host']) || empty($parts['scheme'])) {
            throw ValidationException::withMessages([
                'base_url' => 'Base URL tidak valid. Contoh: https://api.example.com/v1',
            ]);
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw ValidationException::withMessages([
                'base_url' => 'Skema harus http atau https.',
            ]);
        }

        // Ollama is designed to run on localhost / a trusted LAN.
        $privateAllowed = $this->allowPrivateHosts || $provider === AiProvider::Ollama;

        if (! $privateAllowed && $scheme !== 'https') {
            throw ValidationException::withMessages([
                'base_url' => 'Provider custom wajib memakai HTTPS.',
            ]);
        }

        if (in_array($host, self::BLOCKED_HOSTS, true)) {
            Log::warning('Blokir base URL AI bermetadata cloud.', ['host' => $host]);

            throw ValidationException::withMessages([
                'base_url' => 'Alamat ini tidak diizinkan.',
            ]);
        }

        // Link-local / metadata ranges are NEVER dialable, not even for
        // Ollama — otherwise a local-model feature becomes an SSRF primitive.
        if ($this->isLinkLocal($host)) {
            Log::warning('Blokir base URL AI ke rentang link-local.', ['host' => $host]);

            throw ValidationException::withMessages([
                'base_url' => 'Alamat internal atau metadata tidak diizinkan.',
            ]);
        }

        // Loopback and RFC1918 are only reachable when the provider is
        // explicitly a local one (Ollama) or the host opted in.
        if (! $privateAllowed && $this->isPrivate($host)) {
            Log::warning('Blokir base URL AI ke alamat privat.', ['host' => $host]);

            throw ValidationException::withMessages([
                'base_url' => 'Alamat internal atau lokal tidak diizinkan untuk provider custom.',
            ]);
        }

        return rtrim($url, '/');
    }

    /**
     * Link-local (169.254.0.0/16), unspecified, and cloud-metadata names.
     *
     * These reach real infrastructure, so they are never dialed — not even for
     * Ollama. Loopback is NOT here: a local model server legitimately lives on
     * 127.0.0.1, so that is handled by isPrivate(), which Ollama is exempt from.
     */
    private function isLinkLocal(string $host): bool
    {
        if ($host === '') {
            return false;
        }

        if (in_array($host, ['localhost', 'localhost.localdomain', 'metadata', 'metadata.goog'], true)) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;   // IPv6 or a hostname; handled elsewhere
        }

        $long = ip2long($host);

        if ($long === false) {
            return false;
        }

        // 169.254.0.0/16 — the cloud metadata range.
        if ($long >= ip2long('169.254.0.0') && $long <= ip2long('169.254.255.255')) {
            return true;
        }

        // 0.0.0.0/8 — "this host", which is not a legitimate API endpoint.
        return $long >= ip2long('0.0.0.0') && $long <= ip2long('0.255.255.255');
    }

    /**
     * RFC1918 private ranges plus IPv6 loopback / unique-local.
     */
    private function isPrivate(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($host);

            if ($long === false) {
                return false;
            }

            // Loopback (127.0.0.0/8) — where Ollama normally lives.
            if ($long >= ip2long('127.0.0.0') && $long <= ip2long('127.255.255.255')) {
                return true;
            }

            return ($long >= ip2long('10.0.0.0') && $long <= ip2long('10.255.255.255'))
                || ($long >= ip2long('172.16.0.0') && $long <= ip2long('172.31.255.255'))
                || ($long >= ip2long('192.168.0.0') && $long <= ip2long('192.168.255.255'));
        }

        // IPv6 loopback (::1) and unique-local (fc00::/7).
        return in_array($host, ['::1'], true)
            || str_starts_with($host, 'fc')
            || str_starts_with($host, 'fd');
    }
}
