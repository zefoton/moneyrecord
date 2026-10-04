<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Emits a strict, nonce-based Content-Security-Policy.
 *
 * Why a nonce instead of a static policy: the app ships no inline JS in the
 * critical path and every inline <script> gets a fresh nonce, which blocks
 * injected inline payloads even if HTML escaping were ever bypassed.
 *
 * Trusted origins are read from config('security.csp_connect'), so the AI
 * provider hostnames and the Telegram API can be allow-listed explicitly
 * instead of via a wildcard.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));

        $connect = array_merge(
            ["'self'"],
            config('security.csp_connect', [])
        );

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' ".$this->allowCdn(),
            "style-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com 'unsafe-inline'",
            "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:",
            "img-src 'self' data: blob: https:",
            "connect-src ".implode(' ', $connect),
            "frame-src https://challenges.cloudflare.com",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "manifest-src 'self'",
            "worker-src 'self' blob:",
            "upgrade-insecure-requests",
        ]);

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), geolocation=(), microphone=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        // Financial data must never sit in a shared or browser cache.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        // Expose the nonce so Blade can stamp it onto inline scripts/styles.
        $request->attributes->set('csp_nonce', $nonce);

        return $response;
    }

    /**
     * Chart.js and SortableJS are loaded lazily from jsDelivr, so that host has
     * to be script-src allowed. Nothing else external is.
     */
    private function allowCdn(): string
    {
        return 'https://cdn.jsdelivr.net';
    }
}