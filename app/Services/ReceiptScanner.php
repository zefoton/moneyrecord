<?php

namespace App\Services;

use App\Models\AiSetting;
use App\Models\AiProvider;
use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Parses a receipt / bank-statement screenshot into draft transactions.
 *
 * The model NEVER writes anything: it returns a preview list that the user
 * ticks, edits, and only then saves through the normal transaction endpoint.
 * That keeps one write path for money, and means a bad read can never corrupt
 * a ledger.
 */
class ReceiptScanner
{
    private const TIMEOUT = 90;

    /** Vision-capable models, used to validate the user's choice. */
    private const VISION_HINTS = ['gpt-4o', 'gpt-4-turbo', 'gpt-4.1', 'gpt-5', 'o3', 'o4',
        'claude-3', 'claude-sonnet', 'claude-opus', 'claude-haiku',
        'gemini', 'llava', 'llama3.2-vision', 'moondream', 'minicpm', 'qwen-vl'];

    /**
     * @param  string  $imagePath  stored path of the uploaded image
     * @return array{ok: bool, status: string, message: string, items: list<array<string, mixed>>}
     */
    public function scan(AiSetting $setting, string $imagePath): array
    {
        if (! $this->supportsVision($setting->model)) {
            return [
                'ok' => false,
                'status' => 'model_unavailable',
                'message' => 'Model "'.$setting->model.'" tidak bisa membaca gambar. '
                    .'Pilih model yang mendukung vision, misalnya GPT-4o, Claude, atau Gemini.',
                'items' => [],
            ];
        }

        $fullPath = storage_path('app/public/'.ltrim($imagePath, '/'));

        if (! is_file($fullPath)) {
            return ['ok' => false, 'status' => 'missing_file',
                'message' => 'Gambar tidak ditemukan. Coba upload ulang.', 'items' => []];
        }

        $mime = match (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION))) {
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            default => 'image/jpeg',
        };

        $contents = base64_encode((string) file_get_contents($fullPath));

        $result = $this->call($setting, $contents, $mime);

        if (! ($result['ok'] ?? false)) {
            return $result;
        }

        $count = count($result['items']);
        $total = array_sum(array_map(fn ($item) => (float) ($item['amount'] ?? 0), $result['items']));

        return [
            'ok' => true,
            'status' => 'ok',
            'message' => $count > 0
                ? $count.' transaksi terdeteksi. Centang yang mau disimpan.'
                : 'Tidak ada transaksi yang bisa dibaca dari gambar ini.',
            'items' => $result['items'],
            'total' => $total,
        ];
    }

    /** @return array<string, mixed> */
    private function call(AiSetting $setting, string $base64Image, string $mime): array
    {
        $provider = AiProvider::tryFrom($setting->provider) ?? AiProvider::OpenAI;
        $base = $provider->needsBaseUrl()
            ? rtrim((string) $setting->base_url, '/')
            : rtrim($provider->defaultBaseUrl() ?? '', '/');

        $prompt = <<<'TEXT'
        Read this receipt or bank-statement image and return EVERY payment line as JSON.

        Rules:
        - One JSON object per transaction.
        - "type" is "income", "expense", or "transfer".
        - "amount" is a NUMBER (no dots, no currency symbols), Indonesian format:
          "25.000" means 25000. Strip thousand separators.
        - "date" is "YYYY-MM-DD". If the day is missing, use null.
        - "description" is the merchant or item name, max 60 characters.
        - "category_hint" is a short category guess (income or expense).
        - Skip subtotals, taxes, totals, and change lines — only actual payments.
        - If the image is unreadable, return {"items": []}.

        Reply with ONLY this JSON shape, no prose, no markdown fence:
        {"items":[{"type":"expense","amount":25000,"date":"2026-09-15","description":"Kopi","category_hint":"Makan"}]}
        TEXT;

        $payload = match ($provider) {
            AiProvider::Anthropic => [
                'model' => $setting->model,
                'max_tokens' => 2048,
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image', 'source' => [
                            'type' => 'base64',
                            'media_type' => $mime,
                            'data' => $base64Image,
                        ]],
                    ],
                ]],
            ],

            AiProvider::Gemini => [
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => $mime, 'data' => $base64Image]],
                    ],
                ]],
            ],

            default => [
                'model' => $setting->model,
                'max_tokens' => 2048,
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image_url', 'image_url' => [
                            'url' => 'data:'.$mime.';base64,'.$base64Image,
                        ]],
                    ],
                ]],
            ],
        };

        try {
            $response = Http::withHeaders($this->headers($provider, $setting->api_key, $setting->model))
                ->timeout(self::TIMEOUT)
                ->asJson()
                ->post($this->url($provider, $base, $setting->model, $setting->api_key), $payload);
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 'network_error',
                'message' => 'Tidak bisa menghubungi provider AI. Cek koneksi internetmu.', 'items' => []];
        }

        if ($response->failed()) {
            Log::info('Scan struk gagal.', ['http' => $response->status()]);

            return ['ok' => false, 'status' => 'invalid_key',
                'message' => 'Provider menolak permintaan. Periksa API key dan model yang dipilih.', 'items' => []];
        }

        return $this->parse($response, $provider);
    }

    /** @return array<string, mixed> */
    private function parse($response, AiProvider $provider): array
    {
        $data = $response->json();

        $text = match ($provider) {
            AiProvider::Anthropic => $data['content'][0]['text'] ?? '',
            AiProvider::Gemini   => $data['candidates'][0]['content']['parts'][0]['text'] ?? '',
            AiProvider::Ollama   => $data['message']['content'] ?? '',
            default              => $data['choices'][0]['message']['content'] ?? '',
        };

        if (blank($text)) {
            return ['ok' => false, 'status' => 'model_unavailable',
                'message' => 'Model tidak mengembalikan hasil. Coba model lain.', 'items' => []];
        }

        return ['ok' => true, 'items' => $this->normalise($text)];
    }

    /**
     * Turn the model's reply into validated rows. Anything that is not a
     * well-formed transaction is dropped rather than shown to the user.
     *
     * @return list<array<string, mixed>>
     */
    private function normalise(string $text): array
    {
        // Strip code fences and any prose around the JSON.
        $json = trim($text);
        $json = preg_replace('/^```(?:json)?\s*/i', '', $json) ?? $json;
        $json = preg_replace('/```$/', '', $json) ?? $json;

        $start = strpos($json, '{');
        $end = strrpos($json, '}');

        if ($start === false || $end === false) {
            return [];
        }

        $decoded = json_decode(substr($json, $start, $end - $start + 1), true);
        $rows = is_array($decoded) ? ($decoded['items'] ?? $decoded) : [];

        $items = [];

        foreach ((array) $rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $amount = $this->parseAmount($row['amount'] ?? null);

            if ($amount <= 0) {
                continue;
            }

            $type = in_array($row['type'] ?? '', ['income', 'expense'], true)
                ? $row['type']
                : Transaction::TYPE_EXPENSE;

            $date = $this->parseDate($row['date'] ?? null);

            $items[] = [
                'type'          => $type,
                'amount'        => $amount,
                'date'          => $date,
                'description'   => Str::limit((string) ($row['description'] ?? 'Transaksi struk'), 255, ''),
                'category_hint' => Str::limit((string) ($row['category_hint'] ?? ''), 60, ''),
            ];
        }

        return $items;
    }

    /** Accepts 25000, "25.000", "25,000", "Rp25.000", "25.000,00". */
    private function parseAmount($value): float
    {
        if (! is_numeric($value) && ! is_string($value)) {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $raw = trim((string) preg_replace('/^(Rp|IDR)\s*/i', '', trim($value)));

        // If it looks like grouped thousands ("25.000" / "1.234,56"), drop the
        // separator used for grouping and normalise decimal comma to dot.
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $raw)) {
            $raw = str_replace(',', '.', str_replace('.', '', $raw));
        } elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $raw)) {
            $raw = str_replace(',', '', $raw);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $raw)) {
            $raw = str_replace(',', '.', $raw);
        }

        return (float) preg_replace('/[^0-9.]/', '', $raw);
    }

    private function parseDate($value): ?string
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, trim($value));

            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    public function supportsVision(?string $model): bool
    {
        if (blank($model)) {
            return false;
        }

        $needle = strtolower($model);

        foreach (self::VISION_HINTS as $hint) {
            if (str_contains($needle, $hint)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, string> */
    private function headers(AiProvider $provider, ?string $key, ?string $model): array
    {
        return match ($provider) {
            AiProvider::Anthropic => array_filter([
                'x-api-key' => $key,
                'anthropic-version' => '2023-06-01',
            ]),
            AiProvider::Gemini => array_filter(['x-goog-api-key' => $key]),
            AiProvider::Ollama => [],
            default => array_filter([
                'Authorization' => 'Bearer '.$key,
                'HTTP-Referer'  => rtrim((string) config('app.url'), '/'),
                'X-Title'       => config('app.name'),
            ]),
        };
    }

    private function url(AiProvider $provider, string $base, ?string $model, ?string $key): string
    {
        $modelSlug = str_starts_with((string) $model, 'models/')
            ? substr((string) $model, strlen('models/'))
            : (string) $model;

        return match ($provider) {
            AiProvider::Anthropic => $base.'/messages',
            AiProvider::Ollama    => $base.'/api/chat',
            AiProvider::Gemini    => $base.'/models/'.rawurlencode($modelSlug).':generateContent?key='.urlencode((string) $key),
            default               => $base.'/chat/completions',
        };
    }
}
