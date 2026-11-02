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
use Sentry\Laravel\Integration;

require_once __DIR__.'/../app/Support/finfo_polyfill.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\HandleSessionSlug::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->preventRequestsDuringMaintenance(except: [
            'adm_001*',
        ]);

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
            \App\Http\Middleware\RequireOnboarding::class,
            TrackVisits::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/mobile-v1/*',
            'api/*',
        ]);

        $middleware->alias([
            'throttle.auth' => ThrottleAuth::class,
            'role' => EnsureUserHasRole::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->is('api') || $request->is('api-mobile*')) {
                $response->headers->set('Access-Control-Allow-Origin', '*');
                $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS, HEAD');
                $response->headers->set('Access-Control-Allow-Headers', 'Authorization, Content-Type, Accept, X-Requested-With, Origin, X-App-Version');
            }
            return $response;
        });

        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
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