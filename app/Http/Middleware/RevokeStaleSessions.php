<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drops a session whose account no longer exists.
 *
 * Without this, an account deleted while its session cookie is still alive
 * leaves the cookie pointing at a row that is gone, which surfaces as a 500 on
 * every page instead of a clean redirect to the login form. Happens naturally
 * after a database restore, a migration, or an admin purge.
 */
class RevokeStaleSessions
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard();

        // The session claims to be logged in, but the user cannot be resolved.
        $claimsLogin = $request->session()->has($this->sessionKey($guard));
        $resolved = $guard->user();

        if ($claimsLogin && $resolved === null) {
            $guard->forgetUser();
            $request->session()->flush();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Sesi tidak valid. Silakan masuk kembali.',
                ], 401);
            }

            return redirect()->route('login')
                ->with('error', 'Sesi kamu sudah tidak berlaku. Silakan masuk kembali.');
        }

        return $next($request);
    }

    /** Session key Laravel uses for the default web guard's remembered login. */
    private function sessionKey($guard): string
    {
        return 'login_'.$guard->getName().'_'.sha1(\Illuminate\Contracts\Auth\Guard::class);
    }
}
