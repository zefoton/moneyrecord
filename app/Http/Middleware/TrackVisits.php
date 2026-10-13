<?php

namespace App\Http\Middleware;

use App\Services\VisitService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side page-view tracking (1.10.3). Runs after the response is built so
 * it can attach the visitor cookie, and never throws — a tracking bug must not
 * take a page down.
 */
class TrackVisits
{
    public function __construct(private readonly VisitService $visits) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $this->visits->record($request, $response);

        return $response;
    }
}