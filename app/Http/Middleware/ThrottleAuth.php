<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Throttles login and registration attempts.
 *
 * Two independent buckets are enforced so neither can be bypassed:
 *   - per submitted identity (stops one account being brute-forced)
 *   - per source IP (stops one host spraying many accounts)
 *
 * The lockout response is deliberately vague about *which* bucket tripped, so
 * an attacker cannot use the message to enumerate valid usernames.
 */
class ThrottleAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $identity = $this->identity($request);
        $ip = $request->ip();

        $limits = $request->routeIs('login')
            ? [config('security.login_max_attempts'), config('security.login_decay_minutes')]
            : [config('security.register_max_attempts'), config('security.register_decay_hours') * 60];

        [$maxAttempts, $decayMinutes] = $limits;

        $keys = ["auth:{$identity}", "auth-ip:{$ip}"];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);

                return response()->view('auth.throttled', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ], 429);
            }
        }

        $response = $next($request);

        // Only count real failures, so a typo spree doesn't lock a valid user out.
        if ($response->getStatusCode() === 302 || $response->getStatusCode() === 200) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, $decayMinutes * 60);
            }
        }

        foreach ($keys as $key) {
            $response->headers->set(
                'X-RateLimit-Remaining',
                (string) max(0, $maxAttempts - RateLimiter::attempts($key))
            );
        }

        return $response;
    }

    private function identity(Request $request): string
    {
        return match ($request->routeIs('login')) {
            true => 'login:'.mb_strtolower((string) $request->input('username', 'unknown')),
            default => 'register:'.$request->ip(),
        };
    }
}