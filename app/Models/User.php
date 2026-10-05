<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * Laravel generates UUID v7 for this key: time-ordered, so B-tree index
     * locality stays good even at millions of rows.
     */
    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama_lengkap',
        'username',
        'email',
        'no_tlpn',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_suspended' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    // --------------------------------------------------------------- roles

    public function roleEnum(): UserRole
    {
        return $this->role instanceof UserRole ? $this->role : UserRole::User;
    }

    public function isAdmin(): bool
    {
        return $this->roleEnum()->atLeast(UserRole::Admin);
    }

    public function isSuperAdmin(): bool
    {
        return $this->roleEnum() === UserRole::SuperAdmin;
    }

    public function hasRole(UserRole $minimum): bool
    {
        return $this->roleEnum()->atLeast($minimum);
    }

    /**
     * The owner account. It is the only one that may never be deleted,
     * suspended, or demoted — losing it would lock everyone out of the panel.
     */
    public function isOwner(): bool
    {
        return $this->isSuperAdmin();
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    // --------------------------------------------------------------- relations

    public function assets()
    {
        return $this->hasMany(Asset::class)->orderBy('display_order')->orderBy('name');
    }

    public function categories()
    {
        return $this->hasMany(Category::class)->orderBy('display_order')->orderBy('name');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgetSetting()
    {
        return $this->hasOne(BudgetSetting::class);
    }

    public function contacts()
    {
        return $this->hasMany(Contact::class)->orderBy('name');
    }

    public function debts()
    {
        return $this->hasMany(Debt::class)->latest('date');
    }

    public function aiSetting()
    {
        return $this->hasOne(AiSetting::class);
    }

    public function telegramSetting()
    {
        return $this->hasOne(TelegramSetting::class);
    }

    public function aiChats()
    {
        return $this->hasMany(AiChat::class);
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Assets the user marked as "Uangmu". Falls back to every asset so a new
     * account is never shown an empty dashboard.
     */
    public function selectedAssets(): Collection
    {
        $selected = session('selected_assets', []);

        if (is_array($selected) && $selected !== []) {
            return $this->assets->whereIn('id', $selected)->values();
        }

        return $this->assets;
    }

    public function hasSelectedAssets(): bool
    {
        $selected = session('selected_assets', []);

        return is_array($selected) && $selected !== [];
    }
}