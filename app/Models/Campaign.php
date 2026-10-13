<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A bulk-email run: one subject/body sent to a selected segment, either
 * immediately or on a schedule. The actual transport happens per recipient in
 * the queue; this row only tracks the aggregate.
 */
class Campaign extends Model
{
    use HasUuids;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    public const SEGMENT_ALL = 'all';
    public const SEGMENT_USERS = 'users';
    public const SEGMENT_ADMINS = 'admins';

    public const SCHEDULE_NOW = 'now';
    public const SCHEDULE_LATER = 'scheduled';

    public const SEGMENTS = [
        self::SEGMENT_ALL  => 'Semua pengguna',
        self::SEGMENT_USERS => 'Pengguna biasa saja',
        self::SEGMENT_ADMINS => 'Admin & pengelola',
    ];

    protected $fillable = [
        'created_by',
        'subject',
        'body',
        'segment',
        'schedule_type',
        'status',
        'scheduled_at',
        'total_recipients',
        'sent_count',
        'failed_count',
        'opened_count',
        'sent_at',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'id'             => 'string',
            'scheduled_at'   => 'datetime',
            'sent_at'        => 'datetime',
            'total_recipients' => 'integer',
            'sent_count'     => 'integer',
            'failed_count'   => 'integer',
            'opened_count'   => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    public function segmentLabel(): string
    {
        return self::SEGMENTS[$this->segment] ?? $this->segment;
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_SENT, self::STATUS_FAILED], true);
    }
}