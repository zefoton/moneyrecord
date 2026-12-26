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
        // Handle preflight OPTIONS for mobile API
        if ($request->is('api/*') || $request->is('api') || $request->is('api/mobile*')) {
            if ($request->isMethod('OPTIONS')) {
                return response('', 204)->withHeaders([
                    'Access-Control-Allow-Origin' => '*',
                    'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS, HEAD',
                    'Access-Control-Allow-Headers' => 'Authorization, Content-Type, Accept, X-Requested-With, Origin',
                    'Access-Control-Max-Age' => '86400',
                ]);
            }
        }
        $nonce = base64_encode(random_bytes(16));

        // Registered BEFORE $next() runs so Blade views rendered downstream
        // (including error pages rendered by the exception handler) can read it.
        $request->attributes->set('csp_nonce', $nonce);

        $connect = array_merge(
            ["'self'"],
            config('security.csp_connect', [])
        );

        $directives = [
            "default-src 'self'",
            // Turnstile injects its own script, so its origin must be allowed.
            "script-src 'self' 'nonce-{$nonce}' https://challenges.cloudflare.com",
            // No 'unsafe-inline': per CSP3 a nonce makes browsers ignore it
            // entirely, so listing it is misleading - it looks like inline CSS
            // is allowed when in fact every style="" attribute is blocked.
            // Everything dynamic is a class or a server-rendered attribute
            // selector (see app.css [data-width]) instead.
            "style-src 'self' 'nonce-{$nonce}' https://fonts.googleapis.com https://cdnjs.cloudflare.com",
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
        ];

        // Only force HTTPS upgrades when the request itself is over HTTPS;
        // otherwise plain HTTP access (e.g. IP:9797 / 0.0.0.0:9797) breaks CSS/JS.
        if ($request->isSecure()) {
            $directives[] = "upgrade-insecure-requests";
        }

        $csp = implode('; ', $directives);

        $response = $next($request);

        // The sitemap is machine-read XML, not a page: a CSP on it only makes
        // Chrome's XML viewer log spurious "Applying inline style" violations.
        // Every other response keeps the policy.
        if ($request->path() !== 'sitemap.xml') {
            $response->headers->set('Content-Security-Policy', $csp);
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), geolocation=(), microphone=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        // Financial data must never sit in a shared or browser cache.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        if ($request->is('api/*') || $request->is('api') || $request->is('api/mobile*')) {
            $response->headers->set('Access-Control-Allow-Origin', '*');
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS, HEAD');
            $response->headers->set('Access-Control-Allow-Headers', 'Authorization, Content-Type, Accept, X-Requested-With, Origin');
        }

        return $response;
    }
}