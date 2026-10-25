<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class AiSetting extends Model
{
    /** @use HasFactory<\Database\Factories\AiSettingFactory> */
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'enabled',
        'provider',
        'api_key',
        'base_url',
        'model',
        'max_tokens',
        'temperature',
        'status',
        'status_message',
        'status_checked_at',
        'available_models',
        'models_fetched_at',
    ];

    /** @var list<string> */
    protected $hidden = [
        'api_key',
        'base_url',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'max_tokens' => 'integer',
            'temperature' => 'float',
            'available_models' => 'array',
            'status_checked_at' => 'datetime',
            'models_fetched_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * API key is stored encrypted. Reading decrypts transparently; writing
     * encrypts. An empty / null value is stored as null, never as "".
     */
    protected function apiKey(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->decryptOrNull($value),
            set: fn (?string $value) => $this->encryptOrNull($value),
        );
    }

    protected function baseUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->decryptOrNull($value),
            set: fn (?string $value) => $this->encryptOrNull($value),
        );
    }

    private function encryptOrNull(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Crypt::encryptString($value);
    }

    private function decryptOrNull(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            // Key rotated or data corrupted — treat as absent rather than crash.
            return null;
        }
    }

    // ----------------------------------------------------------------- helpers

    public function isReady(): bool
    {
        $provider = AiProvider::tryFrom((string) $this->provider) ?? AiProvider::OpenAI;

        return $this->enabled
            && (! $provider->requiresApiKey() || filled($this->api_key))
            && filled($this->model);
    }

    /** Never reveal the key itself — only a masked hint like "sk-…9f2a". */
    public function maskedKey(): ?string
    {
        $key = $this->api_key;

        if (blank($key)) {
            return null;
        }

        $len = strlen($key);

        if ($len <= 10) {
            return str_repeat('•', $len);
        }

        return substr($key, 0, 4).str_repeat('•', 8).substr($key, -4);
    }
}
