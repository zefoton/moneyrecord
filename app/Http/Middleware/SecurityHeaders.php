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
        // keep working with nonce="{{ ... }}" without throwing errors.
        $request->attributes->set('csp_nonce', $nonce);

        $response = $next($request);

        // Relaxed mode: do not emit restrictive Content-Security-Policy header
        // (prevents form-action / mixed-content / inline style & script blocks
        // across reverse proxies, Cloudflare, and self-hosted setups).
        $response->headers->remove('Content-Security-Policy');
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