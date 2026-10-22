<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = \App\Models\User::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'nama_lengkap' => fake()->name(),
            'username' => strtolower(preg_replace('/[^a-z0-9_.-]/', '', fake()->unique()->userName()) ?: 'user' . fake()->unique()->numerify('####')),
            'email' => fake()->unique()->safeEmail(),
            'no_tlpn' => fake()->numerify('08##########'),
            'password' => static::$password ??= bcrypt('password'),
            'remember_token' => Str::random(10),
            // A factory user is an established account: it has already been
            // through the setup wizard. Tests that care about a brand-new
            // account override this with null — see OnboardingTest.
            'onboarding_completed_at' => now(),
        ];
    }
}
