<?php

namespace App\Services;

/**
 * Turns a raw visitor IP into a two-letter country code, or null when it
 * cannot be known. Consulted only while `visits.geo_enabled` is on.
 */
interface CountryResolver
{
    public function resolve(string $ip): ?string;
}