<?php

namespace Tests\Feature;

use App\Services\MarkdownSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Model output is attacker-influenced (prompt injection through a transaction
 * description, or a hostile provider), so both the write path and the render
 * path must neutralise it.
 *
 * The property under test is "no live tag / no executable URL survives", not
 * "the substring disappears" — escaped text may legitimately still contain the
 * characters, they are simply inert.
 */
class AiOutputSanitizerTest extends TestCase
{
    private function sanitizer(): MarkdownSanitizer
    {
        return app(MarkdownSanitizer::class);
    }

    /** @return array<string, array{0: string, 1: string}> payload => tag that must not survive */
    public static function maliciousPayloads(): array
    {
        return [
            'script tag'       => ['<script>alert(1)</script>', '<script'],
            'event handler'    => ['<img src=x onerror=alert(1)>', '<img'],
            'javascript link'  => ['<a href="javascript:alert(1)">x</a>', '<a href="javascript:'],
            'svg onload'       => ['<svg/onload=alert(1)>', '<svg'],
            'iframe'           => ['<iframe src="https://evil"></iframe>', '<iframe'],
            'style block'      => ['<style>body{background:url(javascript:1)}</style>', '<style'],
            'data uri script'  => ['<a href="data:text/html,<script>alert(1)</script>">x</a>', '<a href="data:'],
            'form injection'   => ['<form action="https://evil"><input name="a"></form>', '<form'],
            'object tag'       => ['<object data="evil.swf"></object>', '<object'],
        ];
    }

    #[Test]
    #[DataProvider('maliciousPayloads')]
    public function stored_html_keeps_no_live_tag(string $payload, string $forbidden): void
    {
        $clean = $this->sanitizer()->sanitizeStoredHtml($payload);

        $this->assertStringNotContainsStringIgnoringCase($forbidden, $clean);
    }

    #[Test]
    #[DataProvider('maliciousPayloads')]
    public function model_markdown_keeps_no_live_tag(string $payload, string $forbidden): void
    {
        $clean = $this->sanitizer()->toHtml($payload);

        $this->assertStringNotContainsStringIgnoringCase($forbidden, $clean);
    }

    #[Test]
    public function it_keeps_safe_formatting(): void
    {
        $html = $this->sanitizer()->toHtml("Halo **dunia**, ini *miring*.\n\n- satu\n- dua");

        $this->assertStringContainsString('<strong>dunia</strong>', $html);
        $this->assertStringContainsString('<em>miring</em>', $html);
        $this->assertStringContainsString('<li>satu', $html);
        $this->assertStringContainsString('<li>dua', $html);
    }

    #[Test]
    public function it_only_links_to_http_and_https(): void
    {
        $html = $this->sanitizer()->toHtml('[aman](https://contoh.id) dan [jahat](javascript:alert(1))');

        $this->assertStringContainsString('https://contoh.id', $html);
        $this->assertStringNotContainsString('<a href="javascript:', $html);
    }

    #[Test]
    public function it_renders_user_text_as_escaped_plain_text(): void
    {
        // The chat template uses {{ }} for user messages, which escapes.
        $rendered = e('<img src=x onerror=alert(1)>');

        $this->assertStringNotContainsString('<img', $rendered);
        $this->assertStringContainsString('&lt;img', $rendered);
    }

    #[Test]
    public function purifying_stored_html_is_idempotent(): void
    {
        $once = $this->sanitizer()->sanitizeStoredHtml('<p>halo <strong>dunia</strong></p>');
        $twice = $this->sanitizer()->sanitizeStoredHtml($once);

        $this->assertSame($once, $twice);
    }

    #[Test]
    public function stored_html_drops_the_dangerous_attribute_entirely(): void
    {
        $clean = $this->sanitizer()->sanitizeStoredHtml('<a href="javascript:alert(1)">klik</a>');

        $this->assertStringNotContainsString('href', $clean);
        $this->assertStringContainsString('klik', $clean);
    }

    #[Test]
    public function it_does_not_leave_a_dangling_javascript_href(): void
    {
        $clean = $this->sanitizer()->toHtml('<a href="javascript:alert(1)">klik</a>');

        $this->assertStringNotContainsString('<a href="javascript:', $clean);
        $this->assertStringContainsString('klik', $clean);
    }
}
