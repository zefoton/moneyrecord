<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per security-relevant event: sign-in, sign-out, failed password,
 * forced logout, ban, impersonation start and end.
 *
 * Both admins and regular users land in this table (`actor_role` separates
 * them), because the brief requires admin logins and ordinary-user logins to be
 * equally traceable — and because an attacker who takes over an admin account
 * is indistinguishable from a normal admin until you can compare them.
 *
 * Append-only. `retentionDays` in settings decides how long rows survive; see
 * SecurityLog::purge().
 */
class SecurityLog extends Model
{
    use HasUuids;

    protected $table = 'security_logs';

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    // created_at only — a security event is immutable.
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'user_name',
        'actor_role',
        'event',
        'outcome',
        'ip',
        'user_agent',
        'context',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta'       => 'array',
            'created_at' => 'datetime',
        ];
    }

    public const LOGIN_SUCCEEDED   = 'login.succeeded';
    public const LOGIN_FAILED      = 'login.failed';
    public const LOGOUT            = 'logout';
    public const SESSION_FORCED    = 'session.force_logout';
    public const ACCOUNT_SUSPENDED = 'account.suspended';
    public const ACCOUNT_UNSUSPENDED = 'account.unsuspended';
    public const ACCOUNT_BANNED    = 'account.banned';
    public const ACCOUNT_UNBANNED  = 'account.unbanned';
    public const PASSWORD_RESET    = 'password.reset';
    public const ACCOUNT_DELETED   = 'account.deleted';
    public const IMPERSONATED      = 'account.impersonated';
    public const IMPERSONATION_END = 'account.impersonation_ended';

    /** Everything the filter dropdown needs, so it cannot drift from reality. */
    public static function events(): array
    {
        return [
            self::LOGIN_SUCCEEDED,
            self::LOGIN_FAILED,
            self::LOGOUT,
            self::SESSION_FORCED,
            self::ACCOUNT_SUSPENDED,
            self::ACCOUNT_UNSUSPENDED,
            self::ACCOUNT_BANNED,
            self::ACCOUNT_UNBANNED,
            self::PASSWORD_RESET,
            self::ACCOUNT_DELETED,
            self::IMPERSONATED,
            self::IMPERSONATION_END,
        ];
    }

    /**
     * Delete rows older than the configured retention window.
     *
     * Called from a scheduled job so the table cannot grow without bound —
     * without this, an always-on app writing one row per sign-in reaches
     * millions of rows and the log screen becomes unusable. Returns the number
     * of rows removed so the caller can report it.
     */
    public static function purge(?int $retentionDays = null): int
    {
        $days = $retentionDays ?? (int) Setting::get('security.log_retention_days', 90);

        if ($days <= 0) {
            // 0 (or a negative value) means "keep forever" — an explicit choice
            // the panel can offer, not a silent no-op.
            return 0;
        }

        $cutoff = now()->subDays($days);

        return static::query()->where('created_at', '<', $cutoff)->delete();
    }

    /** Same policy, applied to the audit trail. Kept separate: different tables. */
    public static function purgeAudit(?int $retentionDays = null): int
    {
        $days = $retentionDays ?? (int) Setting::get('audit.retention_days', 365);

        if ($days <= 0) {
            return 0;
        }

        return AdminAuditLog::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
    }

    /** Newest first — the only ordering the panel ever uses. */
    public function scopeRecent($query, int $limit = 50)
    {
        return $query->orderByDesc('created_at')->limit($limit);
    }

    public function scopeForEvent($query, string $event)
    {
        return $query->where('event', $event);
    }
}