<?php

namespace App\Models;

/**
 * Supported AI providers (BYOK — the user supplies their own API key).
 *
 * Every provider is reached through a plain HTTP POST, so no vendor SDK is
 * required. OpenAI-compatible providers (OpenRouter, Ollama, and most custom
 * endpoints) reuse the same request shape as OpenAI.
 */
enum AiProvider: string
{
    case OpenAI = 'openai';
    case Anthropic = 'anthropic';
    case Gemini = 'gemini';
    case OpenRouter = 'openrouter';
    case Ollama = 'ollama';
    case Custom = 'custom';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::OpenAI     => 'OpenAI',
            self::Anthropic  => 'Anthropic (Claude)',
            self::Gemini     => 'Google Gemini',
            self::OpenRouter => 'OpenRouter',
            self::Ollama     => 'Ollama (lokal)',
            self::Custom     => 'Custom / OpenAI-compatible',
        };
    }

    /** Short explanation shown under the provider picker. */
    public function hint(): string
    {
        return match ($this) {
            self::OpenAI     => 'Butuh API key dari platform.openai.com. Bayar per pemakaian.',
            self::Anthropic  => 'Butuh API key dari console.anthropic.com. Model Claude-nya kuat untuk analisis.',
            self::Gemini     => 'Butuh API key dari Google AI Studio. Ada paket gratis yang cukup generous.',
            self::OpenRouter => 'Satu key untuk/access banyak model dari beberapa vendor.',
            self::Ollama     => 'Model berjalan di komputer/server kamu sendiri. Gratis, tapi perlu Ollama menyala.',
            self::Custom     => 'Endpoint apa pun yang mengikuti format OpenAI (misalnya LM Studio, vLLM, Together).',
        };
    }

    public function needsBaseUrl(): bool
    {
        return $this === self::Custom || $this === self::Ollama;
    }

    public function requiresApiKey(): bool
    {
        return $this !== self::Ollama;
    }

    public function defaultBaseUrl(): ?string
    {
        return match ($this) {
            self::OpenAI     => 'https://api.openai.com/v1',
            self::Anthropic  => 'https://api.anthropic.com/v1',
            self::Gemini     => 'https://generativelanguage.googleapis.com/v1beta',
            self::OpenRouter => 'https://openrouter.ai/api/v1',
            self::Ollama     => 'http://localhost:11434',
            self::Custom     => null,
        };
    }

    public function defaultModel(): ?string
    {
        return match ($this) {
            self::OpenAI     => 'gpt-4o-mini',
            self::Anthropic  => 'claude-3-5-haiku-20241022',
            self::Gemini     => 'gemini-3.1-flash-lite',
            self::OpenRouter => 'meta-llama/llama-3.1-8b-instruct:free',
            self::Ollama     => 'llama3.2',
            self::Custom     => null,
        };
    }

    /**
     * Where the model list is fetched from. Returns null when the provider does
     * not expose a list (models are typed manually instead).
     *
     * @return array{url: string, headers: array<string, string>}|null
     */
    public function modelsEndpoint(?string $baseUrl, ?string $apiKey): ?array
    {
        $base = $this->needsBaseUrl()
            ? rtrim((string) $baseUrl, '/')
            : rtrim($this->defaultBaseUrl() ?? '', '/');

        if ($base === '') {
            return null;
        }

        return match ($this) {
            self::OpenAI, self::OpenRouter, self::Custom => [
                'url'     => $base.'/models',
                'headers' => $this->bearerHeaders($apiKey),
            ],
            self::Ollama => [
                'url'     => $base.'/api/tags',
                'headers' => [],
            ],
            self::Anthropic => [
                'url'     => $base.'/models',
                'headers' => array_filter([
                    'x-api-key'         => $apiKey,
                    'anthropic-version' => '2023-06-01',
                ]),
            ],
            self::Gemini => [
                'url'     => $base.'/models?key='.urlencode((string) $apiKey),
                'headers' => [],
            ],
        };
    }

    /** @return array<string, string> */
    private function bearerHeaders(?string $apiKey): array
    {
        return $apiKey === null ? [] : ['Authorization' => 'Bearer '.$apiKey];
    }

    /**
     * Best-effort human label for a raw model id, used in the panel header.
     */
    public static function labelFor(string $model): string
    {
        return match (true) {
            str_contains($model, 'gpt-4o-mini')  => 'GPT-4o mini',
            str_contains($model, 'gpt-4o')       => 'GPT-4o',
            str_contains($model, 'gpt-4')        => 'GPT-4',
            str_contains($model, 'o1-mini')      => 'o1 mini',
            str_contains($model, 'o1')           => 'o1',
            str_contains($model, 'o3-mini')      => 'o3 mini',
            str_contains($model, 'claude-3-5-sonnet') => 'Claude 3.5 Sonnet',
            str_contains($model, 'claude-3-5-haiku')  => 'Claude 3.5 Haiku',
            str_contains($model, 'claude-3-opus')     => 'Claude 3 Opus',
            str_contains($model, 'claude')       => 'Claude',
            str_contains($model, 'gemini-1.5-flash')  => 'Gemini 1.5 Flash',
            str_contains($model, 'gemini-1.5-pro')    => 'Gemini 1.5 Pro',
            str_contains($model, 'gemini')      => 'Gemini',
            str_contains($model, 'llama')       => 'Llama',
            str_contains($model, 'mistral')     => 'Mistral',
            str_contains($model, 'gemma')       => 'Gemma',
            str_contains($model, 'qwen')        => 'Qwen',
            default                             => $model,
        };
    }
}