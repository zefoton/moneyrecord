<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Which UTM campaign the account originally came from (first touch) and which
 * one it last logged in with (last touch). Only written when a login or
 * registration actually carries UTM parameters — a user with no row is
 * "direct/unknown" in every report.
 */
class UserAttribution extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'last_utm_source',
        'last_utm_medium',
        'last_utm_campaign',
        'last_utm_term',
        'last_utm_content',
        'first_seen_at',
        'last_seen_at',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'id'            => 'string',
            'first_seen_at' => 'datetime',
            'last_seen_at'  => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}