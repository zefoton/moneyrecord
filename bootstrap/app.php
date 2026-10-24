<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackVisits;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RevokeStaleSessions;
use App\Http\Middleware\ThrottleAuth;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/../app/Support/finfo_polyfill.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // No built-in /up health page (it ships a Tailwind-CDN template that our
        // nonce-only CSP blocks). /up is defined as a plain route in
        // routes/web.php serving our own CSP-safe status view instead.
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Transparently rewrite URL session slug prefixes (/mrsess_xxxx/...) to application routes
        $middleware->prepend(\App\Http\Middleware\HandleSessionSlug::class);

        // Every response gets a strict CSP plus hardening headers.
        $middleware->append(SecurityHeaders::class);

        // Exclude safemode /adm_001 from maintenance mode so admin can log in and disable it.
        $middleware->preventRequestsDuringMaintenance(except: [
            'adm_001*',
        ]);

        // The app only ever listens on 127.0.0.1:9797 behind a reverse proxy,
        // so X-Forwarded-* must be honoured. Without this Laravel believes every
        // request comes from the proxy: rate limiting lumps all users into one
        // IP, https is not detected, and secure cookies are never sent — which
        // shows up as an endless CSRF "419" loop for real users.
        //
        // Symfony 6 removed the "*" wildcard, so concrete IPs/CIDRs are needed.
        //
        // env() is NOT usable here: this callback runs while the kernel resolves,
        // before LoadEnvironmentVariables has parsed .env, so it would always
        // fall back to the default. getenv() reads the real process environment,
        // which docker-compose sets, and otherwise falls back to loopback plus
        // the RFC1918 ranges a local reverse proxy can live on.
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) (getenv('TRUSTED_PROXIES')
                ?: '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'))
        )));

        $middleware->trustProxies(
            at: $trustedProxies,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            RevokeStaleSessions::class,
            // Runs after auth, so an incomplete account is bounced into the
            // wizard before it reaches a screen that assumes an asset exists.
            \App\Http\Middleware\RequireOnboarding::class,
            // Page-view analytics (FASE 8): last in the group so the visitor
            // session, auth state and response are all final before we count.
            TrackVisits::class,
        ]);

        // Kecualikan endpoint mobile API dari proteksi CSRF web cookies
        $middleware->validateCsrfTokens(except: [
            'api/mobile-v1/*',
            'api/*',
        ]);

        $middleware->alias([
            'throttle.auth' => ThrottleAuth::class,
            'role' => EnsureUserHasRole::class,
        ]);

        // Authenticated routes: regenerate the session on login to close the
        // session-fixation hole the legacy app had.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            // Let Laravel handle auth failures itself, so an expired session
            // redirects to the login form instead of rendering a 500 page.
            if ($e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Auth\Access\AuthorizationException
                || $e instanceof \Illuminate\Validation\ValidationException
                || $request->expectsJson()) {
                return null;
            }

            $status = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                ? $e->getStatusCode()
                : 500;

            $view = view()->exists("errors.{$status}") ? "errors.{$status}" : 'errors.500';

            return response()->view($view, ['exception' => $e], $status);
        });
    })->create();
