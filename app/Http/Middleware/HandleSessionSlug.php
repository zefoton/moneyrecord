<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleSessionSlug
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();

        if (preg_match('#^/(mrsess_[A-Za-z0-9_-]+)(/.*)?$#', $path, $matches)) {
            $slug = $matches[1];
            $targetPath = $matches[2] ?? '/';

            $request->attributes->set('mrsess_slug', $slug);

            $ref = new \ReflectionProperty($request, 'pathInfo');
            $ref->setValue($request, $targetPath);

            $queryString = $request->getQueryString();
            $request->server->set('REQUEST_URI', $targetPath . ($queryString ? '?' . $queryString : ''));
        }

        return $next($request);
    }
}
