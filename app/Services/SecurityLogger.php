<?php

namespace App\Services;

use App\Models\SecurityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Records security events for both admins and ordinary users.
 *
 * Failures are captured in the same table as successes rather than being
 * dropped on error: "why can't this person get in?" is the single most useful
 * question this table answers, and it is answered by the rows that did not
 * succeed.
 */
class SecurityLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function record(
        string $event,
        User|string|null $user = null,
        string $outcome = 'success',
        ?string $context = null,
        array $meta = [],
    ): void {
        try {
            $user instanceof User
                ? $this->store($event, $user, $outcome, $context, $meta)
                : $this->storeAnonymous($event, $user, $outcome, $context, $meta);
        } catch (\Throwable $e) {
            // A logging failure must not block a login or a ban.
            report($e);
        }
    }

    /** Convenience wrapper for the common "the person in front of us" case. */
    public function fromRequest(string $event, string $outcome = 'success', array $meta = []): void
    {
        $request = request();
        $user = $request?->user();
        $context = $request?->route()?->getName();

        $this->record($event, $user instanceof User ? $user : null, $outcome, $context, $meta);
    }

    private function store(string $event, User $user, string $outcome, ?string $context, array $meta): void
    {
        SecurityLog::create([
            'user_id'    => $user->getKey(),
            // The login identity, not the display name: it is unique, it is what
            // the person actually typed, and it matches the failed-attempt rows
            // written by storeAnonymous() — so one column means one thing.
            'user_name'  => $user->username,
            'actor_role' => $user->roleEnum()->value,
            'event'      => $event,
            'outcome'    => $outcome,
            'ip'         => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'context'    => $context,
            'meta'       => $meta === [] ? null : $meta,
            'created_at' => now(),
        ]);
    }

    private function storeAnonymous(string $event, ?string $identifier, string $outcome, ?string $context, array $meta): void
    {
        SecurityLog::create([
            'user_id'    => null,
            'user_name'  => $identifier,
            'actor_role' => null,
            'event'      => $event,
            'outcome'    => $outcome,
            'ip'         => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'context'    => $context,
            'meta'       => $meta === [] ? null : $meta,
            'created_at' => now(),
        ]);
    }

    /** Remove everything past the retention window. Used by the scheduler. */
    public function purge(): int
    {
        $security = SecurityLog::purge();
        $audit = SecurityLog::purgeAudit();

        if ($security > 0 || $audit > 0) {
            Setting::set('security.last_purge_at', now()->toDateTimeString(), 'security');
            Setting::set('security.last_purge_count', $security + $audit, 'security');
        }

        return $security + $audit;
    }
}