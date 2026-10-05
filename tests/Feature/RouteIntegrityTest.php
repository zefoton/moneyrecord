<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Guards against two mistakes that have actually bitten this app:
 *
 *  1. Two routes registered with the same verb + URI. Laravel keys its route
 *     collection by that pair, so the second silently replaces the first and a
 *     page disappears with no error — which is exactly how the public contact
 *     page vanished. This cannot be detected from Route::getRoutes() at
 *     runtime (the collection is already deduplicated), so the route file is
 *     linted instead.
 *  2. An unnamed route, which makes route() impossible to call from a view.
 */
class RouteIntegrityTest extends TestCase
{
    /**
     * Parse routes/web.php statement by statement.
     *
     * A regex over the whole file would run past the end of one statement and
     * pick up the next route's ->name(), so the source is split on each `Route::`
     * and cut at the terminating semicolon instead.
     *
     * @return array<string, string> "METHOD /uri" => route name
     */
    private function parseRouteDefinitions(): array
    {
        $source = (string) file_get_contents(base_path('routes/web.php'));

        // Normalise whitespace so multi-line definitions stay intact.
        $source = preg_replace('/\s+/', ' ', $source) ?? $source;

        $definitions = [];

        foreach (explode('Route::', $source) as $chunk) {
            if (! preg_match(
                '/^(get|post|put|patch|delete)\(\s*[\x27"]([^\x27"]+)[\x27"]/',
                $chunk,
                $m
            )) {
                continue;
            }

            // Cut at the first semicolon: everything after belongs to another
            // statement (or a closure body), not to this route.
            $statement = explode(';', $chunk)[0];

            $name = preg_match('/->name\(\s*[\x27"]([^\x27"]+)[\x27"]/', $statement, $n) === 1
                ? $n[1]
                : '';

            $method = strtoupper($m[1]);
            $uri = trim($m[2], '/');

            $definitions[$method.' /'.$uri] = $name;
        }

        return $definitions;
    }

    #[Test]
    public function route_file_defines_no_duplicate_verb_and_uri(): void
    {
        $seen = [];

        foreach ($this->parseRouteDefinitions() as $key => $name) {
            $this->assertArrayNotHasKey(
                $key,
                $seen,
                "Duplicate route [{$key}]: '{$name}' collides with '" . ($seen[$key] ?? '?') . "'. "
                .'Laravel keeps only the last one, so the other page will 404.'
            );

            $seen[$key] = $name;
        }
    }

    #[Test]
    public function every_defined_route_has_a_name(): void
    {
        foreach ($this->parseRouteDefinitions() as $key => $name) {
            $this->assertNotSame('', $name, "Route [{$key}] has no ->name(), so views cannot use route().");
        }
    }

    #[Test]
    public function route_names_are_unique(): void
    {
        $names = array_values(array_filter($this->parseRouteDefinitions()));

        $duplicates = array_diff_assoc($names, array_unique($names));

        $this->assertSame([], $duplicates, 'Two routes share the same name.');
    }

    #[Test]
    public function named_routes_are_reachable(): void
    {
        // Each definition must exist in the live route table.
        foreach ($this->parseRouteDefinitions() as $name) {
            $this->assertNotNull(
                Route::getRoutes()->getByName($name),
                "Route name [{$name}] is not registered."
            );
        }
    }

    #[Test]
    public function public_pages_render(): void
    {
        foreach (['/', '/login', '/register', '/help', '/help/aset',
                  '/hubungi-kontak', '/syarat-ketentuan', '/kebijakan-privasi'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
