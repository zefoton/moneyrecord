<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only record of an administrative action.
 *
 * Never updated in place; a retention job is the only thing that deletes rows.
 * Deliberately has no `updated_at` — an audit entry describes a moment, and
 * giving it a mutable timestamp would imply it can change.
 */
class AdminAuditLog extends Model
{
    use HasUuids;

    protected $table = 'admin_audit_logs';

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    // The table has created_at only: an audit row describes one moment and has
    // no updated_at by design. Eloquent would otherwise try to write the column
    // on every insert.
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'old_values',
        'new_values',
        'summary',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** The audit screen groups by these; adding an action should not need a migration. */
    public const ACTIONS = [
        'settings.updated',
        'user.created',
        'user.updated',
        'user.role_changed',
        'user.suspended',
        'user.unsuspended',
        'user.banned',
        'user.unbanned',
        'user.force_logout',
        'user.password_reset',
        'user.deleted',
        'user.impersonated',
        'user.impersonation_ended',
        'transaction.created',
        'transaction.updated',
        'transaction.deleted',
        'backup.triggered',
        'maintenance.toggled',
        'cache.cleared',
        'campaign.sent',
        'announcement.published',
        'category.master_updated',
        'currency.master_updated',
    ];

    /**
     * Keys whose values must never be stored, even when an admin edits them.
     *
     * Audit rows are readable by staff, so anything that would grant access if
     * copied out of the log has to be dropped before it is written.
     */
    private const REDACTED = [
        'password', 'password_confirmation', 'token', 'secret', 'api_key',
        'apikey', 'api_secret', 'authorization', 'private_key', 'pass',
        'client_secret', 'remember_token',
    ];

    /** @return array<string, mixed> */
    public static function redact(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            $lower = strtolower((string) $key);

            foreach (self::REDACTED as $needle) {
                if (str_contains($lower, $needle)) {
                    $clean[$key] = '***';
                    continue 2;
                }
            }

            $clean[$key] = is_array($value)
                ? self::redact($value)
                : $value;
        }

        return $clean;
    }

    /** Most-recent-first activity feed. */
    public function scopeRecent($query, int $limit = 50)
    {
        return $query->orderByDesc('created_at')->limit($limit);
    }
}