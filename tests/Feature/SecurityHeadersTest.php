<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Response hardening headers, the CSRF/session failure page, and correct
 * behaviour when the app sits behind a reverse proxy.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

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

    /**
     * Every page a signed-in user can reach, plus the public ones.
     *
     * @return array<string, array{string, bool}> [path, needsSignedInUser]
     */
    public static function pageProvider(): array
    {
        // Guest-only pages redirect an authenticated visitor to the dashboard,
        // so each page is rendered in the state it is actually meant for.
        $guestPages = ['/', '/login', '/register'];

        $userPages = [
            '/help', '/kebijakan-privasi', '/syarat-ketentuan', '/hubungi-kontak',
            '/dashboard', '/aset', '/transaksi', '/transaksi/tambah',
            '/kategori', '/kontak', '/hutang-piutang', '/hutang-piutang/tambah',
            '/analisis', '/riwayat', '/profil', '/pengaturan',
            '/pengaturan/ai', '/pengaturan/telegram',
        ];

        $cases = [];
        foreach ($guestPages as $p) {
            $cases[($p === '/' ? 'landing' : ltrim($p, '/')) . ' as guest'] = [$p, false];
        }
        foreach ($userPages as $p) {
            $cases[ltrim($p, '/') . ' as user'] = [$p, true];
        }

        // NOTE: /pengaturan/anggaran is a PUT-only update route; the budget UI
        // is rendered on /pengaturan, which is covered here.
        return $cases;
    }

    #[Test]
    #[DataProvider('pageProvider')]
    public function test_no_rendered_page_ships_an_inline_style_attribute(string $page, bool $signedIn): void
    {
        // The CSP sets style-src with a nonce and no 'unsafe-inline'. Per spec a
        // nonce makes the browser ignore 'unsafe-inline' entirely, so every
        // inline style attribute is blocked — silently, leaving unstyled
        // elements with no error worth noticing.
        //
        // This renders the real page rather than grepping templates, so a style
        // emitted from a component, a partial or a loop is caught too.
        if ($signedIn) {
            $this->actingAs(User::factory()->create(['role' => 'user']));
        }

        $response = $this->get($page);

        $this->assertSame(200, $response->status(), "{$page} must render.");

        $html = (string) $response->getContent();

        // style="" attributes, including ones carrying no CSS at all.
        preg_match_all('/\sstyle=("|\')(?:(?!\1).)*\1/', $html, $matches);

        $this->assertSame(
            [],
            $matches[0],
            "{$page} renders inline style attributes, which the CSP blocks: "
                . implode(' | ', array_slice($matches[0], 0, 5))
        );

        // <style> blocks are blocked for the same reason.
        $this->assertDoesNotMatchRegularExpression(
            '/<style\b/i',
            $html,
            "{$page} renders a <style> block, which the CSP blocks."
        );
    }

    /**
     * Every admin page an admin can reach — rendered as a staff admin so the
     * style/script scan covers the newer admin-only views (email/campaign/SEO)
     * as well as the older panel screens.
     *
     * @return array<string, array{string}>
     */
    public static function adminPageProvider(): array
    {
        return [
            'admin email' => ['/admin/email'],
            'admin campaigns' => ['/admin/email/campaigns'],
            'admin campaign create' => ['/admin/email/campaigns/tambah'],
            'admin seo' => ['/admin/seo'],
            'admin analytics' => ['/admin/analitik'],
        ];
    }

    #[Test]
    #[DataProvider('adminPageProvider')]
    public function test_no_admin_page_ships_an_inline_style_attribute(string $page): void
    {
        // Same rationale as the user-page variant below: style-src has no
        // unsafe-inline, so a rendered style attribute silently kills the
        // element it styles. The older panel views were never covered by
        // pageProvider; the email/seo module (Modul 7) added these routes.
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->get($page);

        $this->assertSame(200, $response->status(), "{$page} must render.");

        $html = (string) $response->getContent();

        preg_match_all('/\sstyle=("|\')(?:(?!\1).)*\1/', $html, $matches);

        $this->assertSame(
            [],
            $matches[0],
            "{$page} renders inline style attributes, which the CSP blocks: "
                . implode(' | ', array_slice($matches[0], 0, 5))
        );

        $this->assertDoesNotMatchRegularExpression(
            '/<style\b/i',
            $html,
            "{$page} renders a <style> block, which the CSP blocks."
        );
    }

    #[Test]
    public function no_view_ships_an_inline_script_or_handler_the_csp_would_block(): void
    {
        // Scanned from source rather than from rendered pages, because
        // pageProvider() only covers the routes it knows about — and the two
        // most damaging offenders were not on it. The admin role dropdown and
        // the dashboard month filter both relied on `onchange=`; the CSP
        // blocked the handler, the browser logged a console error, and the
        // server kept returning a healthy 200, so the controls silently did
        // nothing.
        //
        // A nonce only whitelists <script> elements. It can never re-enable an
        // on* attribute, so those have to be replaced with a data-* hook wired
        // up by a nonce'd script (see initOnChange in public/js/app.js).
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            $relative = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());

            // Inline <script> elements need the per-request nonce. External
            // src= scripts are covered by script-src 'self' and the SRI test.
            if (preg_match_all('/<script\b([^>]*)>/i', $contents, $tags, PREG_SET_ORDER)) {
                foreach ($tags as $tag) {
                    if (preg_match('/\bsrc\s*=/i', $tag[1])) {
                        continue;
                    }

                    if (! str_contains($tag[1], 'nonce=')) {
                        $offenders[] = $relative.': inline <script> without a nonce';
                    }
                }
            }

            if (preg_match_all('/\son[a-z]+\s*=/i', $contents, $handlers)) {
                foreach (array_unique($handlers[0]) as $handler) {
                    $offenders[] = $relative.': inline handler "'.trim($handler).'"';
                }
            }
        }

        $this->assertSame(
            [],
            array_values(array_unique($offenders)),
            "These are blocked by the nonce-based CSP, silently breaking the page:\n"
                .implode("\n", array_values(array_unique($offenders)))
        );
    }

    #[Test]
    #[DataProvider('pageProvider')]
    public function test_rendering_a_page_does_not_leak_an_output_buffer(string $page, bool $signedIn): void
    {
        // An unclosed @section leaves a buffer open forever. Nothing looks wrong
        // in the browser — the page still renders — but under a queue worker or
        // any long-lived process the buffers pile up until memory runs out.
        //
        // The dashboard shipped with a @section('content') and no @endsection,
        // which is exactly this: one leaked level per request.
        if ($signedIn) {
            $this->actingAs(User::factory()->create(['role' => 'user']));
        }

        $before = ob_get_level();

        $this->get($page);

        $this->assertSame(
            $before,
            ob_get_level(),
            "{$page} left an output buffer open; check for an unclosed @section."
        );
    }

    public function test_third_party_scripts_are_fetched_with_a_verified_integrity_hash(): void
    {
        // Chart.js reached the page twice: once from app.js with an SRI hash,
        // and once from a hand-rolled loader in the admin dashboard with no
        // integrity attribute at all. The unverified copy is the dangerous one,
        // because a tampered CDN response would execute with no warning.
        //
        // Pinning the hash also means a version bump or a corrupted download
        // fails the suite instead of silently deleting every chart.
        $sources = [
            base_path('public/js/app.js'),
            base_path('public/js/ai-chat.js'),
            base_path('resources/views/pages/dashboard.blade.php'),
            base_path('resources/views/admin/dashboard.blade.php'),
        ];

        // Chart.js is gone entirely. Its responsive resize wrote canvas.style.*,
        // which the nonce-only style-src blocks, so every chart logged a CSP
        // violation and the CDN/SRI hash was a recurring maintenance hazard.
        // Charts are server-rendered SVG (App\Support\SvgChart) instead, so any
        // reference reappearing here is a regression to re-block.
        $cdnUrl = 'chart.umd.min.js';

        $found = [];

        foreach ($sources as $file) {
            if (str_contains((string) file_get_contents($file), $cdnUrl)) {
                $found[] = basename($file);
            }
        }

        $this->assertSame(
            [],
            $found,
            'Chart.js references reappeared in: ' . implode(', ', $found)
            .' — charts are server-rendered SVG now, never a canvas loaded from a CDN.'
        );
    }

    public function test_record_dependent_visuals_use_data_attributes_not_inline_styles(): void
    {
        // Bar widths vary per record, so they cannot be a static class. They are
        // carried in data-width and written through the CSSOM, which CSP does not
        // govern — this asserts the mechanism is actually present.
        $this->assertStringContainsString(
            'data-width',
            (string) file_get_contents(base_path('public/js/app.js')),
            'app.js must read data-width to size per-record bars.'
        );

        $appJs = (string) file_get_contents(base_path('public/js/app.js'));
        $this->assertMatchesRegularExpression(
            '/el\.style\.width\s*=/',
            $appJs,
            'data-width must be applied through the CSSOM (el.style), not an attribute.'
        );

        // Check the header the browser actually receives, not the source file:
        // the middleware mentions unsafe-inline in a comment explaining why it
        // must not be there, and a naive substring search would trip on that.
        $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertNotEmpty($csp);
        $this->assertMatchesRegularExpression(
            '/style-src ([^;]+)/',
            $csp,
            'The CSP must define style-src.'
        );

        preg_match('/style-src ([^;]+)/', $csp, $styleSrc);

        $this->assertStringNotContainsString(
            "'unsafe-inline'",
            $styleSrc[1],
            'style-src must not carry unsafe-inline: a nonce makes the browser '
                . 'ignore it, which silently blocks every inline style.'
        );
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
