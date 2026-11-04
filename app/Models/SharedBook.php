<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SharedBook extends Model
{
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'owner_id',
        'name',
        'description',
        'icon',
        'color',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'shared_book_members')
            ->withPivot('role', 'created_at')
            ->withTimestamps();
    }

    public function bookMembers(): HasMany
    {
        return $this->hasMany(SharedBookMember::class, 'shared_book_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'shared_book_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'shared_book_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'shared_book_id');
    }

    public function hasMember(User|string $user): bool
    {
        $userId = $user instanceof User ? $user->id : $user;
        return $this->owner_id === $userId || $this->members()->where('users.id', $userId)->exists();
    }

    public function isMember(User|string $user): bool
    {
        return $this->hasMember($user);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SharedBookInvitation::class, 'shared_book_id');
    }

    public function pendingInvitations(): HasMany
    {
        return $this->hasMany(SharedBookInvitation::class, 'shared_book_id')->where('status', 'pending');
    }

    public function fundRequests(): HasMany
    {
        return $this->hasMany(SharedBookFundRequest::class, 'shared_book_id');
    }

    public function pendingFundRequests(): HasMany
    {
        return $this->hasMany(SharedBookFundRequest::class, 'shared_book_id')->where('status', 'pending');
    }
}