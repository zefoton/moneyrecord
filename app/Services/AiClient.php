<?php

namespace App\Services;

use App\Models\AiProvider;
use App\Models\AiSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Minimal HTTP client for the supported AI providers.
 *
 * No vendor SDKs: every provider is reached with a plain POST so the app stays
 * light and adding a provider is a single match arm.
 *
 * The contract every method obeys:
 *   - Success -> ['ok' => true, 'content' => string, ...]
 *   - Failure -> ['ok' => false, 'status' => <stored status>, 'message' => <plain language>]
 */
class AiClient
{
    private const TIMEOUT = 60;

    /**
     * Send a chat completion request.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    public function chat(AiSetting $setting, array $messages): array
    {
        $provider = AiProvider::tryFrom($setting->provider) ?? AiProvider::OpenAI;

        if ($provider->requiresApiKey() && blank($setting->api_key)) {
            return $this->fail('missing_key', 'API key belum diisi.');
        }

        $payload = match ($provider) {
            AiProvider::Anthropic => $this->anthropicPayload($messages, $setting),
            AiProvider::Gemini    => $this->geminiPayload($messages, $setting),
            default               => $this->openAiPayload($messages, $setting, $provider),
        };

        $url = $this->chatUrl($provider, $setting->api_key, $setting->base_url, $setting->model);

        try {
            $response = Http::withHeaders($this->headersFor($provider, (string) $setting->api_key, $setting->base_url))
                ->timeout(self::TIMEOUT)
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            Log::warning('Koneksi ke provider AI gagal.', [
                'provider' => $provider->value,
                'error'    => $e->getMessage(),
            ]);

            return $this->fail('network_error', 'Tidak bisa menghubungi server provider AI.');
        }

        if ($response->failed()) {
            return $this->fromErrorResponse($provider, $response);
        }

        return $this->fromSuccessResponse($provider, $response);
    }

    /**
     * Fetch the models this key can actually use.
     *
     * @return array{ok: bool, status: string, message: string, models: list<array{id: string, label: string}>}
     */
    public function models(AiSetting $setting): array
    {
        $provider = AiProvider::tryFrom($setting->provider) ?? AiProvider::OpenAI;

        if ($provider->requiresApiKey() && blank($setting->api_key)) {
            return [
                'ok' => false, 'status' => 'missing_key',
                'message' => 'Isi API key terlebih dahulu, lalu muat daftar model.',
                'models' => [],
            ];
        }

        $endpoint = $provider->modelsEndpoint($setting->base_url, $setting->api_key);

        if ($endpoint === null) {
            return [
                'ok' => false, 'status' => 'model_unavailable',
                'message' => 'Provider ini tidak menyediakan daftar model. Tulis nama model secara manual.',
                'models' => [],
            ];
        }

        try {
            $response = Http::withHeaders($endpoint['headers'])
                ->timeout(20)
                ->acceptJson()
                ->get($endpoint['url']);
        } catch (ConnectionException) {
            return [
                'ok' => false, 'status' => 'network_error',
                'message' => 'Tidak bisa menghubungi server provider. Cek internet atau alamat base URL.',
                'models' => [],
            ];
        }

        if ($response->failed()) {
            $error = $this->classify($response);

            return [
                'ok' => false,
                'status' => $error['status'],
                'message' => $error['message'],
                'models' => [],
            ];
        }

        $models = $this->parseModels($provider, $response->json());

        return [
            'ok' => true,
            'status' => 'ok',
            'message' => count($models) > 0
                ? 'Daftar model berhasil dimuat.'
                : 'Provider tidak mengembalikan model apa pun untuk key ini.',
            'models' => $models,
        ];
    }

    // ----------------------------------------------------------------- payloads

    /** @return array<string, mixed> */
    private function openAiPayload(array $messages, AiSetting $setting, AiProvider $provider): array
    {
        $payload = [
            'model'    => $setting->model,
            'messages' => $messages,
            'max_tokens' => $setting->max_tokens,
            'temperature' => $setting->temperature,
        ];

        if ($provider === AiProvider::Ollama) {
            $payload['stream'] = false;
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    private function geminiPayload(array $messages, AiSetting $setting): array
    {
        $system = array_values(array_filter(
            array_map(fn ($m) => $m['role'] === 'system' ? $m['content'] : null, $messages)
        ));

        $contents = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'system') {
                continue;
            }
            $contents[] = [
                'role'  => $m['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => (string) $m['content']]],
            ];
        }

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'maxOutputTokens' => $setting->max_tokens,
                'temperature'     => $setting->temperature,
            ],
        ];

        if ($system !== []) {
            $payload['systemInstruction'] = [
                'parts' => [['text' => implode("\n\n", $system)]],
            ];
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    private function anthropicPayload(array $messages, AiSetting $setting): array
    {
        $system = array_values(array_filter(
            array_map(fn ($m) => $m['role'] === 'system' ? $m['content'] : null, $messages)
        ));

        $chat = array_values(array_filter(
            $messages,
            fn ($m) => $m['role'] !== 'system'
        ));

        return [
            'model'      => $setting->model,
            'system'     => implode("\n\n", $system),
            'messages'   => $chat,
            'max_tokens' => $setting->max_tokens,
            'temperature' => $setting->temperature,
        ];
    }

    /** @return array<string, string> */
    private function headersFor(AiProvider $provider, string $apiKey, ?string $baseUrl): array
    {
        return match ($provider) {
            AiProvider::Anthropic => array_filter([
                'x-api-key'         => $apiKey,
                'anthropic-version' => '2023-06-01',
            ]),
            AiProvider::Gemini => array_filter([
                'x-goog-api-key' => $apiKey,
            ]),
            AiProvider::Ollama => [],
            default => array_filter([
                'Authorization' => 'Bearer '.$apiKey,
                // OpenRouter asks callers to identify themselves.
                'HTTP-Referer'  => rtrim((string) config('app.url'), '/'),
                'X-Title'       => config('app.name'),
            ]),
        };
    }

    private function chatUrl(AiProvider $provider, ?string $apiKey, ?string $baseUrl, ?string $model = null): string
    {
        $base = $provider->needsBaseUrl()
            ? rtrim((string) $baseUrl, '/')
            : rtrim($provider->defaultBaseUrl() ?? '', '/');
        $modelSlug = $this->stripGeminiPrefix((string) $model);

        return match ($provider) {
            AiProvider::Anthropic => $base.'/messages',
            AiProvider::Ollama    => $base.'/api/chat',
            AiProvider::Gemini    => $base.'/models/'.rawurlencode($modelSlug).':generateContent?key='.urlencode((string) $apiKey),
            default               => $base.'/chat/completions',
        };
    }
    // ------------------------------------------------------------------ helpers

    /**
     * Extract assistant text from a provider's success response.
     *
     * @return array<string, mixed>
     */
    private function fromSuccessResponse(AiProvider $provider, Response $response): array
    {
        $data = $response->json();

        $content = match ($provider) {
            AiProvider::Anthropic => $this->firstStringBlock($data['content'] ?? []),
            AiProvider::Gemini   => $data['candidates'][0]['content']['parts'][0]['text'] ?? null,
            AiProvider::Ollama   => $data['message']['content'] ?? null,
            default              => $data['choices'][0]['message']['content'] ?? null,
        };

        if (blank($content)) {
            Log::warning('Respons AI kosong.', [
                'provider' => $provider->value,
                'body'     => mb_substr($response->body(), 0, 500),
            ]);

            return $this->fail('model_unavailable', 'Model tidak mengembalikan jawaban. Coba model lain.');
        }

        return [
            'ok'      => true,
            'status'  => 'ok',
            'content' => $content,
            'usage'   => [
                'prompt'     => $data['usage']['prompt_tokens'] ?? null,
                'completion' => $data['usage']['completion_tokens'] ?? null,
                'total'      => $data['usage']['total_tokens'] ?? null,
            ],
        ];
    }

    /**
     * Translate an HTTP failure into a stored status + human message.
     *
     * @return array<string, mixed>
     */
    private function fromErrorResponse(AiProvider $provider, Response $response): array
    {
        $error = $this->classify($response);

        Log::info('Provider AI menolak permintaan.', [
            'provider' => $provider->value,
            'http'     => $response->status(),
            'body'     => mb_substr($response->body(), 0, 400),
        ]);

        return $this->fail($error['status'], $error['message']);
    }
    /**
     * Map an HTTP status + provider error body onto one of our stored states.
     *
     * @return array{status: string, message: string}
     */
    private function classify(Response $response): array
    {
        $status = $response->status();
        $body   = mb_strtolower($response->body());

        return match (true) {
            $status === 401, $status === 403 => [
                'status'  => str_contains($body, 'expired') ? 'expired' : 'invalid_key',
                'message' => str_contains($body, 'expired')
                    ? 'API key kamu sudah kedaluwarsa. Buat key baru di dashboard provider lalu perbarui di sini.'
                    : 'API key ditolak oleh provider. Periksa kembali key-nya.',
            ],

            $status === 429 => [
                'status'  => 'rate_limited',
                'message' => 'Batas penggunaan provider tercapai. Tunggu sekitar satu menit lalu coba lagi.',
            ],

            $status === 404 => [
                'status'  => 'model_unavailable',
                'message' => 'Model tidak ditemukan. Muat ulang daftar model, lalu pilih yang tersedia.',
            ],

            $status === 402, str_contains($body, 'insufficient_quota') => [
                'status'  => 'expired',
                'message' => 'Saldo atau kuota provider kamu habis. Tambah saldo, lalu perbarui key bila perlu.',
            ],

            $status >= 500 => [
                'status'  => 'network_error',
                'message' => 'Server provider sedang bermasalah. Coba lagi beberapa saat lagi.',
            ],

            default => [
                'status'  => 'invalid_key',
                'message' => 'Provider menolak permintaan. Periksa API key, base URL, dan model yang dipilih.',
            ],
        };
    }

    /** @param list<array<string, mixed>> $blocks */
    private function firstStringBlock(array $blocks): ?string
    {
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'text' && filled($block['text'] ?? null)) {
                return (string) $block['text'];
            }
        }

        return null;
    }

    /**
     * Normalise the three model-list shapes (OpenAI-style, Ollama /api/tags,
     * Gemini /models) into one list.
     *
     * @param  array<string, mixed>|null  $data
     * @return list<array{id: string, label: string}>
     */
    private function parseModels(AiProvider $provider, ?array $data): array
    {
        $rows = match ($provider) {
            AiProvider::Ollama => array_map(
                fn ($m) => ['id' => (string) ($m['name'] ?? ''), 'label' => (string) ($m['name'] ?? '')],
                $data['models'] ?? []
            ),
            AiProvider::Gemini => array_values(array_filter(array_map(
                function ($m) {
                    $methods = $m['supportedGenerationMethods'] ?? ['generateContent'];
                    if (! in_array('generateContent', $methods, true)) {
                        return null;
                    }
                    $id = $this->stripGeminiPrefix((string) ($m['name'] ?? ''));
                    // Filter out deprecated models that return 404 for new users
                    if (in_array($id, ['gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-2.0-flash', 'gemini-1.5-flash', 'gemini-1.5-pro'], true)) {
                        return null;
                    }
                    return [
                        'id'    => $id,
                        'label' => $this->stripGeminiPrefix((string) ($m['displayName'] ?? $m['name'] ?? '')),
                    ];
                },
                $data['models'] ?? []
            ))),
            default => array_map(
                fn ($m) => [
                    'id'    => (string) ($m['id'] ?? ''),
                    'label' => AiProvider::labelFor((string) ($m['id'] ?? '')),
                ],
                $data['data'] ?? []
            ),
        };

        // Drop blanks, dedupe, sort for a stable dropdown.
        return collect($rows)
            ->filter(fn ($m) => filled($m['id'] ?? null))
            ->unique('id')
            ->sortBy('id')
            ->values()
            ->all();
    }

    /** Gemini returns "models/gemini-1.5-flash"; the chat API wants the bare id. */
    private function stripGeminiPrefix(string $model): string
    {
        return str_starts_with($model, 'models/')
            ? substr($model, strlen('models/'))
            : $model;
    }

    /** @return array<string, mixed> */
    private function fail(string $status, string $message): array
    {
        return ['ok' => false, 'status' => $status, 'message' => $message];
    }
}
