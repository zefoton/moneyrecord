<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Visit;
use App\Models\VisitGeoCache;
use App\Support\Device;
use App\Support\IpHash;
use App\Support\Utm;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records one page view per GET HTML response.
 *
 * All the "should this be tracked at all" checks live here: master toggle,
 * bot exclusion, admin/static/API paths, HTTP method, response status, and
 * per-IP exclusions (1.10.9). Nothing ever throws — tracking must never break
 * a page — so failures are swallowed after a log line.
 */
class VisitService
{
    public const COOKIE_NAME = 'visit_sid';
    public const SESSION_GAP_MINUTES = 30;

    /** @var list<string> path prefixes that are never page views. */
    private const SKIP_PREFIXES = [
        '/admin', '/api', '/assets', '/storage', '/css', '/js', '/vendor',
        '/up', '/logout', '/impersonate/stop',
    ];

    private const SKIP_EXACT = [
        '/robots.txt', '/sitemap.xml', '/manifest.webmanifest', '/inject',
    ];

    public function __construct(private readonly CountryResolver $resolver = new IpApiCountryResolver) {}

    public function record(Request $request, Response $response): void
    {
        try {
            if ($this->shouldSkip($request, $response)) {
                return;
            }

            $utm = Utm::fromRequest($request);
            $referrer = $this->cleanReferrer($request->headers->get('referer'));

            $sessionKey = $this->sessionKey($request, $response);
            $ip = $request->ip();
            $ipHash = IpHash::make($ip);

            Visit::create([
                'session_key'  => $sessionKey,
                'user_id'      => $request->user()?->getAuthIdentifier(),
                'path'         => Str::limit($request->path(), 255),
                'referrer'     => $referrer,
                'utm_source'   => $utm['utm_source'] ?? null,
                'utm_medium'   => $utm['utm_medium'] ?? null,
                'utm_campaign' => $utm['utm_campaign'] ?? null,
                'utm_term'     => $utm['utm_term'] ?? null,
                'utm_content'  => $utm['utm_content'] ?? null,
                'ip_hash'      => $ipHash,
                'user_agent'   => Str::limit((string) $request->userAgent(), 255) ?: null,
                'device'       => Device::detect($request->userAgent()),
                'country'      => $this->country($ip, $ipHash),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('visit.record_failed', ['error' => $e->getMessage()]);
        }
    }

    /** @return bool true = do NOT record */
    private function shouldSkip(Request $request, Response $response): bool
    {
        if (! Setting::get('visits.enabled', true)) {
            return true;
        }

        if (! $request->isMethod('GET')) {
            return true;
        }

        if ($response->getStatusCode() >= 400) {
            return true;
        }

        $contentType = (string) $response->headers->get('Content-Type');
        if ($contentType !== '' && ! str_contains($contentType, 'text/html')) {
            return true;
        }

        $path = '/'.ltrim($request->path(), '/');

        if (in_array($path, self::SKIP_EXACT, true)) {
            return true;
        }

        foreach (self::SKIP_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix) || $path === $prefix) {
                return true;
            }
        }

        if (Device::isBot($request->userAgent())) {
            return true;
        }

        if ($this->isExcludedIp($request->ip())) {
            return true;
        }

        return false;
    }

    private function isExcludedIp(?string $ip): bool
    {
        if ($ip === null || $ip === '') {
            return false;
        }

        $raw = (string) Setting::get('visits.exclude_ips', '');

        foreach (preg_split('/[\r\n,]+/', $raw) ?: [] as $entry) {
            $entry = trim($entry);

            if ($entry !== '' && $this->ipMatches($ip, $entry)) {
                return true;
            }
        }

        return false;
    }

    /** Plain IP or CIDR (v4 only — the app is behind a v4-ingress proxy). */
    private function ipMatches(string $ip, string $entry): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        if (str_contains($entry, '/')) {
            [$subnet, $bits] = explode('/', $entry, 2);
            $bits = (int) $bits;

            $ipLong = ip2long($ip);
            $subnetLong = ip2long($subnet);

            if ($ipLong === false || $subnetLong === false || $bits < 0 || $bits > 32) {
                return false;
            }

            $mask = $bits === 0 ? 0 : (~0 << (32 - $bits)) & 0xFFFFFFFF;

            return ($ipLong & $mask) === ($subnetLong & $mask);
        }

        return filter_var($entry, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $entry === $ip;
    }

    private function cleanReferrer(?string $referer): ?string
    {
        $referer = trim((string) $referer);

        if ($referer === '') {
            return null;
        }

        return Str::limit($referer, 255);
    }

    /**
     * Reuse (or mint) the per-browser visitor id. It is a random UUID, held in
     * an HttpOnly SameSite cookie, and the only thing that ties page views of
     * one anonymous visitor together.
     */
    private function sessionKey(Request $request, Response $response): string
    {
        $existing = $request->cookies->get(self::COOKIE_NAME);

        if (is_string($existing) && preg_match('/^[a-f0-9-]{36}$/i', $existing)) {
            return mb_strtolower($existing);
        }

        $key = (string) \Illuminate\Support\Str::uuid();

        $response->headers->setCookie(
            \Symfony\Component\HttpFoundation\Cookie::create(
                self::COOKIE_NAME,
                $key,
                time() + 60 * 60 * 24 * 365,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'Lax',
            )
        );

        return $key;
    }

    private function country(?string $ip, ?string $ipHash): ?string
    {
        if ($ip === null || $ipHash === null || ! Setting::get('visits.geo_enabled', false)) {
            return null;
        }

        $cached = VisitGeoCache::query()->find($ipHash);

        $staleDays = $cached === null ? null : $cached->checked_at?->diffInDays(now());

        if ($cached !== null && $staleDays !== null && $staleDays < 14) {
            return $cached->country;
        }

        $country = $this->resolver->resolve($ip);

        VisitGeoCache::query()->updateOrCreate(
            ['ip_hash' => $ipHash],
            ['country'   => $country, 'checked_at' => now()],
        );

        return $country;
    }
}