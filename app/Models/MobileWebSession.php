<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileWebSession extends Model
{
    use HasUuids;

    protected $table = 'mobile_web_sessions';

    protected $fillable = [
        'user_id',
        'token',
        'target_path',
        'ip_address',
        'user_agent',
        'hits',
        'expires_at',
        'used_at',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at'    => 'datetime',
            'hits'       => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public static function createSession(User $user, ?string $targetPath = null, int $hours = 4): self
    {
        $rawToken = bin2hex(random_bytes(24));
        $fullToken = 'mrmobsess_' . $rawToken;

        return self::create([
            'user_id'     => $user->id,
            'token'       => $fullToken,
            'target_path' => $targetPath ?: 'dashboard',
            'expires_at'  => now()->addHours($hours),
        ]);
    }

    public function isValid(): bool
    {
        return ! $this->isExpired();
    }
}