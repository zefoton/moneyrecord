<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackReport extends Model
{
    use HasUuids;

    public const CATEGORIES = ['pesan', 'keluhan', 'saran', 'bug'];

    public const STATUS_NEW = 'new';
    public const STATUS_READ = 'read';
    public const STATUS_DONE = 'done';

    protected $fillable = [
        'user_id',
        'category',
        'message',
        'screenshot_path',
        'status',
        'reply',
        'replied_at',
        'replier_name',
        'ip',
        'user_agent',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'id'         => 'string',
            'replied_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOpen(): bool
    {
        return $this->status !== self::STATUS_DONE;
    }
}