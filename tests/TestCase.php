<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Hard guard: the test suite must never touch the real application database.
 *
 * `docker compose` injects DB_CONNECTION=mysql into the container, so a test
 * run without this check would happily run RefreshDatabase against live data.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = config('database.default');
        $database = config('database.connections.'.$connection.'.database');

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            $this->fail(
                "Refusing to run tests against [{$connection}/{$database}]. "
                .'Tests must use an in-memory SQLite database.'
            );
        }
    }
}
