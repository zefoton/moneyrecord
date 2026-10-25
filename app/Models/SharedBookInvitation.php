<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedBookInvitation extends Model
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
        'inviter_id',
        'invitee_id',
        'status',
        'role',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(SharedBook::class, 'shared_book_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter_id');
    }

    public function invitee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invitee_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
};