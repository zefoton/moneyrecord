<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RevokeStaleSessions;
use App\Http\Middleware\ThrottleAuth;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Every response gets a strict CSP plus hardening headers.
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            RevokeStaleSessions::class,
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

            return response()->view("errors.{$status}", [], $status);
        });
    })->create();
