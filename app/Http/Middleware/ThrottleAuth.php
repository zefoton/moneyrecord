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
    /** Set by the controller when a login attempt actually failed. */
    public const FAILED_FLAG = '_throttle_auth_failed';

    public function handle(Request $request, Closure $next): Response
    {
        $isLogin = $this->isLogin($request);
        $identity = $this->identity($request, $isLogin);
        $ip = $request->ip();

        [$maxAttempts, $decaySeconds] = $isLogin
            ? [(int) config('security.login_max_attempts'), (int) config('security.login_decay_minutes') * 60]
            : [(int) config('security.register_max_attempts'), (int) config('security.register_decay_hours') * 3600];

        // Login is throttled on (submitted identity + source IP); registration
        // only ever on the source IP, since it has no meaningful identity yet.
        $keys = $isLogin
            ? ["login:{$identity}", "login-ip:{$ip}"]
            : ["register-ip:{$ip}"];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);

                return response()->view('auth.throttled', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ], 429);
            }
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            if ($request->attributes->get(self::FAILED_FLAG, false)) {
                foreach ($keys as $key) {
                    RateLimiter::hit($key, $decaySeconds);
                }
            }

            throw $e;
        }

        // Count ONLY real failures. The controller marks the request; we never
        // infer it from a status code, because a successful login redirects
        // (302) exactly like a rejected one does.
        if ($request->attributes->get(self::FAILED_FLAG, false)) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, $decaySeconds);
            }
        } elseif ($isLogin && \Illuminate\Support\Facades\Auth::check()) {
            // A correct password clears the identity bucket, so a user who
            // fumbles a few times is never locked out by their own typos.
            RateLimiter::clear($keys[0]);
        } elseif (! $isLogin) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, $decaySeconds);
            }
        }

        $response->headers->set(
            'X-RateLimit-Remaining',
            (string) max(0, $maxAttempts - RateLimiter::attempts($keys[0]))
        );

        return $response;
    }

    /**
     * The POST route is named `login.store`; `login` is the GET form.
     */
    private function isLogin(Request $request): bool
    {
        return $request->routeIs('login.store');
    }

    private function identity(Request $request, bool $isLogin): string
    {
        if (! $isLogin) {
            return 'register';
        }

        return 'login:'.mb_strtolower(trim((string) $request->input('username', 'unknown')));
    }
}