<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One page view. Written server-side by the TrackVisits middleware.
 *
 * Privacy: the raw IP never lands here — only a salted SHA-256, and that only
 * so a naive DB leak stays unrecoverable. Sessions are reconstructed from
 * `session_key` (a random UUID cookie) with a 30-minute gap.
 */
class Visit extends Model
{
    use HasUuids;

    public const DEVICE_MOBILE = 'mobile';
    public const DEVICE_TABLET = 'tablet';
    public const DEVICE_DESKTOP = 'desktop';
    public const DEVICE_OTHER = 'other';

    protected $fillable = [
        'session_key',
        'user_id',
        'path',
        'referrer',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'ip_hash',
        'user_agent',
        'device',
        'country',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'id' => 'string',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}