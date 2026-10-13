<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAttribution;
use App\Support\Utm;
use Illuminate\Http\Request;

/**
 * First-/last-touch UTM attribution (1.10.2).
 *
 * Only runs on successful login/registration. The first ever capturable UTM
 * becomes first_touch; every later UTM overwrites only last_touch, so a report
 * can tell "where the account originally came from" apart from "where it last
 * came from". Request without UTM leaves the row untouched.
 */
class AttributionService
{
    public function touch(User $user, ?array $utm, ?\Illuminate\Support\Carbon $at = null): void
    {
        if ($utm === null) {
            return;
        }

        $at ??= now();

        $row = UserAttribution::query()->firstOrNew(['user_id' => $user->id]);

        $firstTouch = $row->exists
            ? [
                'utm_source'   => $row->utm_source,
                'utm_medium'   => $row->utm_medium,
                'utm_campaign' => $row->utm_campaign,
                'utm_term'     => $row->utm_term,
                'utm_content'  => $row->utm_content,
            ]
            : $this->firstTouch($utm);

        $row->fill($firstTouch);
        $row->last_utm_source   = $utm['utm_source'] ?? null;
        $row->last_utm_medium   = $utm['utm_medium'] ?? null;
        $row->last_utm_campaign = $utm['utm_campaign'] ?? null;
        $row->last_utm_term     = $utm['utm_term'] ?? null;
        $row->last_utm_content  = $utm['utm_content'] ?? null;
        $row->first_seen_at = $row->first_seen_at ?? $at;
        $row->last_seen_at  = $at;
        $row->save();
    }

    /** @param  array<string, string>  $utm */
    private function firstTouch(array $utm): array
    {
        return [
            'utm_source'   => $utm['utm_source'] ?? null,
            'utm_medium'   => $utm['utm_medium'] ?? null,
            'utm_campaign' => $utm['utm_campaign'] ?? null,
            'utm_term'     => $utm['utm_term'] ?? null,
            'utm_content'  => $utm['utm_content'] ?? null,
        ];
    }
}