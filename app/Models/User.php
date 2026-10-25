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
        'role',
        // Blocking state (Modul 2). is_suspended is the persisted "blocked now"
        // flag; the reason/until columns explain the block.
        'is_suspended',
        'suspension_reason',
        'suspended_until',
        'banned_at',
        'banned_reason',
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
            'suspended_until' => 'datetime',
            'banned_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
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
     * suspended, or demoted â€” losing it would lock everyone out of the panel.
     */
    public function isOwner(): bool
    {
        return $this->isSuperAdmin();
    }

    // --------------------------------------------------------------- blocking

    /**
     * Temporary block: an admin set is_suspended with a reason, and either no
     * expiry (indefinite) or an expiry still in the future. A suspension whose
     * until-date has passed is no longer a suspension.
     */
    public function isSuspended(): bool
    {
        if ($this->banned_at !== null) {
            return false;
        }

        if (! $this->is_suspended) {
            return false;
        }

        return $this->suspended_until === null || $this->suspended_until->isFuture();
    }

    /** Permanent block. Only a superadmin can lift it. */
    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    /** Suspended or banned â€” the superset any guard must check. */
    public function isBlocked(): bool
    {
        return $this->isBanned() || $this->isSuspended();
    }

    /**
     * Text shown to the account on a blocked login attempt. Defaults to a
     * plain "disabled" so an old row with only is_suspended set still reads
     * sensibly.
     */
    public function blockMessage(): string
    {
        if ($this->isBanned() || $this->banned_reason) {
            $reason = $this->banned_reason ? ": {$this->banned_reason}" : '';

            return "Akun kamu telah diblokir secara permanen{$reason}. Silakan ajukan banding via email ke support@beznproject.com.";
        }

        if ($this->is_suspended || $this->suspension_reason) {
            $reason = $this->suspension_reason ? " (Alasan: {$this->suspension_reason})" : '';
            $until = $this->suspended_until ? ' sampai ' . \App\Support\Tanggal::lengkap($this->suspended_until) : '';

            return "Akun kamu sedang disuspend sementara{$until}{$reason}. Silakan ajukan banding via email ke support@beznproject.com.";
        }

        return 'Akun kamu sedang dinonaktifkan. Silakan hubungi support@beznproject.com untuk bantuan.';
    }

    /**
     * Clear a suspension that has already run out. Returns true when a block
     * was actually lifted, so callers can log the release once rather than on
     * every request.
     */
    public function releaseExpiredSuspension(): bool
    {
        if ($this->banned_at !== null || ! $this->is_suspended) {
            return false;
        }

        // No expiry at all â€” the suspension is indefinite and stays until an
        // admin lifts it.
        if ($this->suspended_until === null) {
            return false;
        }

        if ($this->suspended_until->isFuture()) {
            return false;
        }

        $this->forceFill([
            'is_suspended' => false,
            'suspension_reason' => null,
            'suspended_until' => null,
        ])->save();

        return true;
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

    public function ownedSharedBooks()
    {
        return $this->hasMany(SharedBook::class, 'owner_id');
    }

    public function sharedBooks()
    {
        return $this->belongsToMany(SharedBook::class, 'shared_book_members')
            ->withPivot('role', 'created_at')
            ->withTimestamps();
    }

    public function allSharedBooks()
    {
        return SharedBook::where('owner_id', $this->id)
            ->orWhereHas('members', fn ($q) => $q->where('users.id', $this->id))
            ->latest();
    }

    public function feedbackReports()
    {
        return $this->hasMany(FeedbackReport::class)->latest('created_at');
    }

    public function sharedBookInvitations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SharedBookInvitation::class, 'invitee_id');
    }

    public function pendingSharedBookInvitations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SharedBookInvitation::class, 'invitee_id')->where('status', 'pending');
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

    // ------------------------------------------------------------- onboarding

    /**
     * Whether this account still owes the setup wizard.
     *
     * Only regular users go through it. Admins land on their panel and the
     * superadmin owner account is purely administrative, so forcing either of
     * them to create an asset would be wrong.
     */
    public function needsOnboarding(): bool
    {
        return $this->roleEnum() === UserRole::User
            && $this->onboarding_completed_at === null;
    }

    public function markOnboardingComplete(): void
    {
        $this->forceFill(['onboarding_completed_at' => now()])->save();
    }
}