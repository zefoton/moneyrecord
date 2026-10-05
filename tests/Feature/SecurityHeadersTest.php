<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Tests\TestCase;

/**
 * Response hardening headers, the CSRF/session failure page, and correct
 * behaviour when the app sits behind a reverse proxy.
 */
class SecurityHeadersTest extends TestCase
{
    public function test_responses_carry_a_strict_nonce_based_csp_and_hardening_headers(): void
    {
        // Financial data must never be cached or framed, and injected inline
        // scripts must not run even if HTML escaping were bypassed.
        $response = $this->get('/');

        $response->assertOk();

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertIsString($csp);

        // A per-request nonce is what makes the policy actually strict.
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\/=]+'/", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);

        // Turnstile and the AI providers must be reachable, but nothing else.
        $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);
        $this->assertStringContainsString('connect-src \'self\'', $csp);

        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame('same-origin', $response->headers->get('Cross-Origin-Opener-Policy'));
        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control')
        );
    }

    public function test_each_response_gets_a_fresh_nonce(): void
    {
        // Reusing one nonce across responses would defeat the point, since an
        // attacker who saw one page could reuse its nonce.
        $first = $this->get('/')->headers->get('Content-Security-Policy');
        $second = $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertNotSame($first, $second);
    }

    public function test_a_stale_session_is_told_to_reload_instead_of_showing_a_bare_419(): void
    {
        // CSRF verification is deliberately skipped while the suite runs, so the
        // environment is flipped to reproduce a genuinely stale token.
        $this->app['env'] = 'production';

        $response = $this->post('/admin/artikel', []);

        $response->assertStatus(419);
        $response->assertSee('Sesi kamu sudah berakhir');
        $response->assertSee('Muat ulang halaman');
    }

    public function test_every_http_error_renders_a_real_page_not_a_bare_500(): void
    {
        // A missing errors/* view turns a friendly 404/405 into an opaque 500,
        // which looks like an outage to the user.
        foreach ([403, 404, 405, 419, 422, 429, 500, 503] as $code) {
            $this->assertTrue(
                view()->exists("errors.{$code}"),
                "errors.{$code}.blade.php is missing, so that error renders as a 500."
            );
        }

        // A wrong method on a real route must land on the 405 page.
        $this->put('/login', [])->assertStatus(405)->assertSee('Permintaan tidak diizinkan');
    }

    public function test_reverse_proxy_headers_are_honoured(): void
    {
        // Without trusted proxies Laravel believes every request comes from the
        // proxy itself, so https is never detected, secure cookies are never
        // sent and per-IP throttling collapses into one shared bucket. That
        // combination is what makes real users hit endless CSRF 419s.
        $this->app->get(\Illuminate\Http\Middleware\TrustProxies::class);

        $response = $this->withServerVariables([
            'REMOTE_ADDR'            => '172.29.0.5',
            'HTTP_X_FORWARDED_FOR'   => '203.0.113.10',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST'  => 'money.example.com',
        ])->get('/');

        $response->assertOk();

        // The proxy's own address must be what we trust and rate limit on.
        $this->assertSame(
            '203.0.113.10',
            request()->ip(),
            'X-Forwarded-For should resolve to the real client IP.'
        );
        $this->assertTrue(
            request()->isSecure(),
            'A TLS-terminating proxy must make request()->isSecure() true.'
        );
        $this->assertSame(
            'money.example.com',
            request()->getHost(),
            'The public host must be read from X-Forwarded-Host.'
        );
    }

    public function test_untrusted_proxy_cannot_spoof_the_client_ip(): void
    {
        // Trusting proxies must be limited to real proxy addresses, otherwise
        // anyone could forge X-Forwarded-For and dodge login throttling.
        $response = $this->withServerVariables([
            'REMOTE_ADDR'          => '198.51.100.66',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
        ])->get('/');

        $response->assertOk();
        $this->assertSame(
            '198.51.100.66',
            request()->ip(),
            'An untrusted remote address must not be allowed to spoof the IP.'
        );
    }
}
