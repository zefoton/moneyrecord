<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedBookFundRequest extends Model
{
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'shared_book_id',
        'requester_id',
        'target_user_id',
        'amount',
        'description',
        'status',
        'source_asset_id',
        'transaction_id',
        'responded_at',
    ];

    protected $casts = [
        'amount'       => 'float',
        'responded_at' => 'datetime',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(SharedBook::class, 'shared_book_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function sourceAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'source_asset_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
