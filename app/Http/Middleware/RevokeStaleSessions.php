<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates the authenticated session on every web request.
 *
 * Two failure modes are handled here, in one place, because both mean "this
 * session must not continue":
 *
 *  1. Stale session — the account was deleted (database restore, migration,
 *     admin purge). Without this the user gets a 500 on every page.
 *  2. Suspended account — an admin turned the account off. It must take effect
 *     on the target's very next request, not whenever they happen to log out.
 */
class RevokeStaleSessions
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user !== null) {
            // A suspension whose until-date has run out clears itself here, so
            // an ongoing session is only locked out for its actual duration.
            if ($user->releaseExpiredSuspension()) {
                $user->refresh();
            }

            // A blocked account loses access immediately. The owner account is
            // exempt so the panel can never be locked out. The message shows
            // the stored reason — the person in front of this session is the
            // account's own user, so nothing sensitive leaks.
            if ($user->isBlocked() && ! $user->isOwner()) {
                return $this->endSession($request, $user->blockMessage());
            }

            return $next($request);
        }

        // Auth said no, but the session still claims to be logged in — either
        // the account was deleted or the session was tampered with.
        if ($this->sessionClaimsLogin($request)) {
            return $this->endSession($request, 'Sesi kamu sudah tidak berlaku. Silakan masuk kembali.');
        }

        return $next($request);
    }

    private function endSession(Request $request, string $message): Response
    {
        Auth::guard()->forgetUser();
        $request->session()->flush();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 401);
        }

        return redirect()->route('login')->with('error', $message);
    }

    /**
     * Detect a session that believes it is authenticated even though the guard
     * could not resolve a user.
     */
    private function sessionClaimsLogin(Request $request): bool
    {
        $key = 'login_'.Auth::guard()->getName().'_'
            .sha1(\Illuminate\Contracts\Auth\Guard::class);

        if ($request->session()->has($key)) {
            return true;
        }

        // Fall back to Laravel's default "remember me" cookie, which stores the
        // user id even when the session payload has already been dropped.
        $cookie = $request->cookie(
            Auth::guard()->getRecallerName()
        );

        return is_string($cookie) && $cookie !== '';
    }
}
