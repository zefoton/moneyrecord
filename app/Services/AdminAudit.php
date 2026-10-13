<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Writes the admin audit trail.
 *
 * Every administrative action goes through here so the answer to "who changed
 * the Saweria link?" is always a query away rather than a guess. Redaction and
 * failure handling are deliberately embedded: an audit row is unreadable
 * unless it is safe to expose, and a failed write must never take down the
 * action it was meant to describe.
 */
class AdminAudit
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function record(
        Authenticatable|null $actor,
        string $action,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?string $summary = null,
    ): void {
        try {
            /** @var User|null $actor */
            AdminAuditLog::create([
                'actor_id'     => $actor?->getAuthIdentifier(),
                'actor_name'   => $actor instanceof User
                    ? ($actor->nama_lengkap ?: $actor->username)
                    : null,
                'actor_role'   => $actor instanceof User ? $actor->roleEnum()->value : null,
                'action'       => $action,
                'subject_type' => $subject?->getTable(),
                'subject_id'   => $subject?->getKey(),
                'subject_label' => $subject instanceof User
                    ? ($subject->nama_lengkap ?: $subject->username ?: $subject->email)
                    : ($subject?->getAttribute('name') ?? null),
                'old_values'   => $old === [] ? null : AdminAuditLog::redact($old),
                'new_values'   => $new === [] ? null : AdminAuditLog::redact($new),
                'summary'      => $summary,
                'ip'           => request()?->ip(),
                'user_agent'   => request()?->userAgent(),
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
            // Auditing is secondary to the action itself. Swallowing here would
            // otherwise turn a read-only DB hiccup into a 500 during an admin
            // edit — but it must be visible, so it goes to the app log.
            Log::error('audit.write_failed', [
                'action' => $action,
                'error'  => $e->getMessage(),
            ]);
        }
    }

    /**
     * Record only the keys that actually changed, which is what makes the log
     * readable — a full row diff per edit drowns the interesting line.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public static function diff(array $old, array $new): array
    {
        $changedOld = [];
        $changedNew = [];

        foreach ($new as $key => $value) {
            if (! array_key_exists($key, $old)) {
                $changedNew[$key] = $value;

                continue;
            }

            if ((string) $old[$key] !== (string) $value) {
                $changedOld[$key] = $old[$key];
                $changedNew[$key] = $value;
            }
        }

        return [$changedOld, $changedNew];
    }
}