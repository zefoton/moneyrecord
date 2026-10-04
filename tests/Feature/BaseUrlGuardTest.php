<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Services\BaseUrlGuard;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * SSRF guard: a user-supplied AI base URL must never be able to point the
 * server at cloud metadata or an internal service.
 */
class BaseUrlGuardTest extends TestCase
{
    private function guard(): BaseUrlGuard
    {
        return new BaseUrlGuard;
    }

    private function assertRejected(string $url, AiProvider $provider = AiProvider::Custom): void
    {
        try {
            $this->guard()->validate($provider, $url);
            $this->fail("Expected [$url] to be rejected for {$provider->value}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('base_url', $e->errors());
        }
    }

    /** @test */
    public function it_rejects_cloud_metadata_endpoints(): void
    {
        $this->assertRejected('http://169.254.169.254/latest/meta-data/');
        $this->assertRejected('https://169.254.169.254/');
        $this->assertRejected('http://metadata.google.internal/computeMetadata/v1/');
    }

    /** @test */
    public function it_rejects_loopback_and_private_ranges_for_custom_providers(): void
    {
        $this->assertRejected('http://127.0.0.1:11434');
        $this->assertRejected('http://localhost:8080/v1');
        $this->assertRejected('http://10.0.0.5/v1');
        $this->assertRejected('http://192.168.1.10/v1');
        $this->assertRejected('http://172.16.4.4/v1');
    }

    /** @test */
    public function it_requires_https_for_custom_providers(): void
    {
        $this->assertRejected('http://api.example.com/v1');
    }

    /** @test */
    public function it_rejects_non_http_schemes(): void
    {
        $this->assertRejected('file:///etc/passwd');
        $this->assertRejected('gopher://evil.example.com');
        $this->assertRejected('ftp://files.example.com');
    }

    /** @test */
    public function it_rejects_malformed_urls(): void
    {
        $this->assertRejected('not a url');
        $this->assertRejected('://missing-scheme');
    }

    /** @test */
    public function it_allows_a_public_https_custom_endpoint(): void
    {
        $this->assertSame(
            'https://api.example.com/v1',
            $this->guard()->validate(AiProvider::Custom, 'https://api.example.com/v1/')
        );
    }

    /** @test */
    public function ollama_may_point_at_localhost(): void
    {
        // Local models are the entire point of the Ollama provider.
        $this->assertSame(
            'http://127.0.0.1:11434',
            $this->guard()->validate(AiProvider::Ollama, 'http://127.0.0.1:11434')
        );
        $this->assertSame(
            'http://192.168.1.50:11434',
            $this->guard()->validate(AiProvider::Ollama, 'http://192.168.1.50:11434')
        );
    }

    /** @test */
    public function ollama_still_cannot_reach_cloud_metadata(): void
    {
        $this->assertRejected('http://169.254.169.254/', AiProvider::Ollama);
        $this->assertRejected('http://metadata.google.internal/', AiProvider::Ollama);
    }

    /** @test */
    public function an_empty_url_defaults_to_localhost_only_for_ollama(): void
    {
        $this->assertSame('http://127.0.0.1:11434', $this->guard()->validate(AiProvider::Ollama, ''));
        $this->assertRejected('', AiProvider::Custom);
    }
}
