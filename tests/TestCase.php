<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

/**
 * The test suite must never touch the real application database.
 *
 * This guard exists because of a real incident: PHPUnit's <env> values are
 * visible to getenv(), but a CACHED config file (created by ./optimise.sh)
 * still told Laravel to use MySQL. RefreshDatabase then ran migrate:fresh
 * against production and wiped it. Order matters here — the check runs BEFORE
 * parent::setUp(), because that is where RefreshDatabase fires.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->assertSafeTestDatabase();

        parent::setUp();
    }

    /**
     * Boot the application, then verify the connection Laravel actually resolved.
     *
     * Checking getenv() is not enough, and that gap already cost this project its
     * entire database once. phpunit.xml declares
     *
     *     <env name="DB_CONNECTION" force="true" value="sqlite"/>
     *
     * and PHPUnit rewrites the process variable before any test runs, so an
     * env-based guard inspects a value the suite itself has just overwritten and
     * happily approves a run against MySQL. The resolved config cannot be
     * spoofed that way.
     *
     * This runs inside createApplication(), which the base TestCase calls BEFORE
     * RefreshDatabase fires, so the check lands ahead of migrate:fresh rather
     * than after the damage.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($connection !== 'pgsql' || (! str_contains($database, 'test') && ! str_contains($database, 'testing')) || $database === 'moneyrecord') {
            throw new RuntimeException(
                "Refusing to run tests: Laravel resolved the {$connection} connection to "
                ."database \"{$database}\". The suite must use a dedicated PostgreSQL test database (e.g. moneyrecord_test), "
                .'because RefreshDatabase runs migrate:fresh and would wipe the main database. '
                .'Run ./test.sh, which forces the right environment.'
            );
        }

        return $app;
    }

    protected function tearDown(): void
    {
        if (file_exists(storage_path('framework/down'))) {
            \Illuminate\Support\Facades\Artisan::call('up');
        }

        parent::tearDown();
    }

    /**
     * Fail fast if the suite is pointed at a real database.
     */
    private function assertSafeTestDatabase(): void
    {
        // Layer 1 — a cached config would override PHPUnit's env values.
        $cachedConfig = __DIR__.'/../bootstrap/cache/config.php';

        if (is_file($cachedConfig)) {
            throw new RuntimeException(
                'Refusing to run tests: config is cached (bootstrap/cache/config.php), '
                .'so DB settings would come from the cached file instead of PHPUnit. '
                .'Run ./test.sh, which clears it first.'
            );
        }

        // Layer 2 — the process environment must point at PostgreSQL test database.
        $connection = (string) getenv('DB_CONNECTION');
        $database = (string) getenv('DB_DATABASE');

        if ($connection !== 'pgsql' || (! str_contains($database, 'test') && ! str_contains($database, 'testing')) || $database === 'moneyrecord') {
            throw new RuntimeException(
                "Refusing to run tests: DB_CONNECTION={$connection}, DB_DATABASE={$database}. "
                .'Use ./test.sh, which forces a dedicated PostgreSQL test database (moneyrecord_test).'
            );
        }
    }
}
