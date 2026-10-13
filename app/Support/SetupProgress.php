<?php

namespace App\Support;

use App\Models\User;

/**
 * Where a brand-new account stands in the setup wizard.
 *
 * Both the progress indicator and the "send them back where they were" redirect
 * in RequireOnboarding read from here, so the UI and the guard can never
 * disagree about what is left to do.
 *
 * Steps are derived from real data (does the account own an asset? an income
 * category? an expense category?) rather than a counter in the session. That
 * makes a refresh harmless and keeps the wizard self-healing.
 */
final class SetupProgress
{
    public const STEPS = [
        1 => ['key' => 'asset', 'label' => 'Aset', 'route' => 'setup.asset'],
        2 => ['key' => 'categories', 'label' => 'Kategori', 'route' => 'setup.categories'],
        3 => ['key' => 'transaction', 'label' => 'Transaksi', 'route' => 'setup.transaction'],
        4 => ['key' => 'done', 'label' => 'Selesai', 'route' => 'setup.done'],
    ];

    public static function currentStep(User $user): int
    {
        if ($user->assets()->exists()) {
            return self::hasBaseCategories($user) ? 3 : 2;
        }

        return 1;
    }

    public static function hasAsset(User $user): bool
    {
        return $user->assets()->exists();
    }

    /** Both an income and an expense category are needed — one alone is not a working app. */
    public static function hasBaseCategories(User $user): bool
    {
        $types = $user->categories()
            ->whereIn('type', ['income', 'expense'])
            ->pluck('type')
            ->unique();

        return $types->contains('income') && $types->contains('expense');
    }

    /**
     * The step an incomplete account should be shown, as a route name.
     *
     * Step 3 (first transaction) is always skippable, so anything past the
     * categories lands on the completion screen instead.
     */
    public static function firstIncompleteStep(User $user): string
    {
        return match (self::currentStep($user)) {
            1 => 'setup.asset',
            2 => 'setup.categories',
            default => 'setup.done',
        };
    }

    /** @return array{current:int,total:int,percent:int} */
    public static function summary(User $user): array
    {
        $current = self::currentStep($user);

        return [
            'current' => $current,
            'total'   => count(self::STEPS),
            // Step 1 is the first thing still to do, so nothing is filled yet.
            'percent' => (int) round((($current - 1) / count(self::STEPS)) * 100),
        ];
    }
}