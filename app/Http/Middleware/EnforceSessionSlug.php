<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionSlug
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        // Retrieve or initialize session slug
        $sess = $request->session()->get('mrsess');
        if (! $sess) {
            $sess = 'mrsess_' . Str::random(12);
            $request->session()->put('mrsess', $sess);
        }
        try {
            if (session()->isStarted()) {
                session()->put('mrsess', $sess);
            }
        } catch (\Throwable) {}

        $slugInUrl = $request->attributes->get('mrsess_slug');

        // In browser / web requests (not testing), if accessing authenticated user GET route:
        // ensure URL carries the active session slug.
        if (! app()->environment('testing') && $request->isMethod('GET') && $slugInUrl !== $sess) {
            $targetPath = $request->getPathInfo();
            $queryString = $request->getQueryString();
            $redirectUrl = '/' . $sess . ($targetPath === '/' ? '' : $targetPath) . ($queryString ? '?' . $queryString : '');

            return redirect($redirectUrl);
        }

        return $next($request);
    }
}
