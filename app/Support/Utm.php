<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * UTM campaign parameters carried by a request.
 *
 * Values are trimmed and capped for storage; an empty/whitespace value is
 * dropped so `?utm_source=` never writes a blank attribution row.
 */
final class Utm
{
    private const FIELDS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    /**
     * @param  array<string, mixed>  $params  query parameters (already decoded)
     * @return array<string, string>|null null when nothing UTM-ish is present
     */
    public static function fromArray(array $params): ?array
    {
        $out = [];

        foreach (self::FIELDS as $field) {
            $raw = $params[$field] ?? null;
            $value = trim((string) $raw);

            if ($value !== '') {
                $out[$field] = Str::limit($value, 190);
            }
        }

        return $out === [] ? null : $out;
    }

    /** @return array<string, string>|null */
    public static function fromRequest(Request $request): ?array
    {
        return self::fromArray($request->query());
    }

    public static function has(Request $request): bool
    {
        return self::fromRequest($request) !== null;
    }
}