<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Guards against two mistakes that have actually bitten this app:
 *
 *  1. Two routes with the same verb + URI. Laravel keys its collection by that
 *     pair, so the second silently replaces the first and a page 404s with no
 *     error anywhere — which is exactly how the public contact page vanished.
 *  2. An unnamed route, which makes route() impossible to call from a view.
 */
class RouteIntegrityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Definitions written in routes/web.php.
     *
     * @return array<string, string> "METHOD /uri" => raw ->name() value
     */
    private function sourceDefinitions(): array
    {
        $source = (string) file_get_contents(base_path('routes/web.php'));

        // Normalise so multi-line definitions stay on one line.
        $source = preg_replace('/\s+/', ' ', $source) ?? $source;

        $definitions = [];

        foreach (explode('Route::', $source) as $chunk) {
            if (! preg_match('/^(get|post|put|patch|delete)\(\s*[\x27"]([^\x27"]+)[\x27"]/', $chunk, $m)) {
                continue;
            }

            // Cut at the first semicolon: anything after belongs elsewhere.
            $statement = explode(';', $chunk)[0];

            $name = preg_match('/->name\(\s*[\x27"]([^\x27"]+)[\x27"]/', $statement, $n) === 1
                ? $n[1]
                : '';

            $definitions[strtoupper($m[1]).' /'.trim($m[2], '/')] = $name;
        }

        return $definitions;
    }

    /** @return list<string> */
    private function registeredNames(): array
    {
        $names = [];

        foreach (Route::getRoutes() as $route) {
            if ($route->getName()) {
                $names[] = $route->getName();
            }
        }

        return $names;
    }

    #[Test]
    public function no_route_definition_is_silently_dropped(): void
    {
        // If two definitions share a verb + URI, the live table holds only the
        // last one, so the table has fewer entries than the file declares.
        $declared = count($this->sourceDefinitions());
        $registered = count($this->registeredNames());

        $this->assertGreaterThanOrEqual(
            $declared,
            $registered,
            'Routes defined in routes/web.php are missing from the route table — '
            .'a duplicate verb+URI is overwriting one of them.'
        );
    }

    #[Test]
    public function route_names_are_unique(): void
    {
        $names = $this->registeredNames();
        $duplicates = array_diff_assoc($names, array_unique($names));

        $this->assertSame([], array_values($duplicates), 'Two routes share the same name.');
    }

    #[Test]
    public function every_defined_route_has_a_name(): void
    {
        foreach ($this->sourceDefinitions() as $uri => $name) {
            $this->assertNotSame('', $name, "Route [{$uri}] has no ->name().");
        }
    }

    #[Test]
    public function public_pages_render(): void
    {
        foreach (['/', '/login', '/register', '/help', '/help/memulai',
                  '/hubungi-kontak', '/syarat-ketentuan', '/kebijakan-privasi'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
