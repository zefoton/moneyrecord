<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class TelegramSetting extends Model
{
    /** @use HasFactory<\Database\Factories\TelegramSettingFactory> */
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
        'bot_token',
        'bot_username',
        'chat_id',
        'status',
        'status_message',
        'status_checked_at',
        'alert_due_date',
        'alert_overdue',
        'alert_budget',
        'reminder_days_before',
    ];

    /** @var list<string> */
    protected $hidden = [
        'bot_token',
        'chat_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'alert_due_date' => 'boolean',
            'alert_overdue' => 'boolean',
            'alert_budget' => 'boolean',
            'reminder_days_before' => 'integer',
            'status_checked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function botToken(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->decryptOrNull($value),
            set: fn (?string $value) => [$this->encryptOrNull($value)],
        );
    }

    protected function chatId(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->decryptOrNull($value),
            set: fn (?string $value) => [$this->encryptOrNull($value)],
        );
    }

    private function encryptOrNull(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : Crypt::encryptString($value);
    }

    private function decryptOrNull(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    // ----------------------------------------------------------------- helpers

    public function isReady(): bool
    {
        return $this->enabled
            && filled($this->bot_token)
            && filled($this->chat_id);
    }
}