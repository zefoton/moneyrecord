<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasUuids;

    protected $fillable = [
        'title',
        'body',
        'is_published',
        'starts_at',
        'ends_at',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'id'          => 'string',
            'is_published' => 'boolean',
            'starts_at'   => 'datetime',
            'ends_at'     => 'datetime',
        ];
    }

    /** The single banner currently live: published and inside its window. */
    public static function active(): ?self
    {
        return self::query()
            ->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->latest('starts_at')
            ->first();
    }
}