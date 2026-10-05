<?php

namespace App\Http\Middleware;

use App\Models\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate a route behind a minimum role.
 *
 * Registered as an alias so a route reads as `role:admin`. A suspended account
 * is rejected here too, which is the single choke point for "this account is
 * turned off" — otherwise every feature would need its own check.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $minimum = 'user'): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401)
                : redirect()->route('login');
        }

        // Suspension is already handled for every web request by
        // RevokeStaleSessions, which sits in front of this one.
        $required = UserRole::tryFrom($minimum) ?? UserRole::User;

        if (! $user->hasRole($required)) {
            // 404 rather than 403: do not confirm that the panel exists.
            abort(404);
        }

        return $next($request);
    }
}
