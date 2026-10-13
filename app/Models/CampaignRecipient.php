<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One destination of a campaign. Pending rows are claimed by the queue, then
 * flipped to sent/failed with the EmailLog link so an "opened" bounce-back can
 * be mapped back to the campaign later.
 */
class CampaignRecipient extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_OPENED = 'opened';

    protected $fillable = [
        'campaign_id',
        'user_id',
        'email',
        'status',
        'error',
        'email_log_id',
        'sent_at',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'id'       => 'string',
            'sent_at'  => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function emailLog(): BelongsTo
    {
        return $this->belongsTo(EmailLog::class);
    }
}