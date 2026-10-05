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

        // Layer 2 — the process environment must point at in-memory SQLite.
        $connection = (string) getenv('DB_CONNECTION');
        $database = (string) getenv('DB_DATABASE');

        if ($connection !== 'sqlite' || ($database !== '' && $database !== ':memory:')) {
            throw new RuntimeException(
                "Refusing to run tests: DB_CONNECTION={$connection}, DB_DATABASE={$database}. "
                .'Use ./test.sh, which forces an in-memory SQLite database.'
            );
        }
    }
}
