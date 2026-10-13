<?php

namespace App\Http\Middleware;

use App\Support\SetupProgress;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a brand-new regular account through the setup wizard before it can use
 * the app.
 *
 * Why this is a redirect and not a hard gate: an empty account cannot produce a
 * meaningful dashboard. Asset, categories and an opening transaction are the
 * three things every later screen assumes exist, so onboarding collects them
 * once, in order, and only then releases the account.
 *
 * Admins and the superadmin owner are exempt — see User::needsOnboarding().
 * Leaving this route list is open would let a user mark onboarding complete
 * without ever creating an asset, so only the wizard itself and logout are
 * reachable while incomplete.
 */
class RequireOnboarding
{
    /** Route names an incomplete account is still allowed to hit. */
    private const WIZARD_ROUTES = [
        'setup.index',
        'setup.asset',
        'setup.asset.store',
        'setup.categories',
        'setup.categories.store',
        'setup.transaction',
        'setup.transaction.store',
        'setup.transaction.skip',
        'setup.done',
        'setup.finish',
    ];

    /**
     * Routes that never depend on the wizard and must run for every account.
     *
     * Kept as a separate list on purpose. Folding `logout` into WIZARD_ROUTES
     * makes the completed-account branch below treat it as a wizard screen and
     * bounce it to the dashboard instead of letting the controller run — so
     * signing out silently stopped working for everyone already onboarded.
     */
    private const ALWAYS_ALLOWED = [
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        // A superadmin inspecting a user by impersonation must see that
        // dashboard as-is, complete or not — the wizard is for the account's
        // own first login, not for the admin's out-of-body visit.
        if ($request->session()->has('impersonator_id')) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if (in_array($routeName, self::ALWAYS_ALLOWED, true)) {
            return $next($request);
        }

        // Admins and the superadmin owner never owe setup, so they walk straight
        // past both directions of this guard.
        if (! $user->needsOnboarding()) {
            return $this->isWizardRoute($routeName)
                ? redirect()->route('dashboard')
                : $next($request);
        }

        if ($this->isWizardRoute($routeName)) {
            return $next($request);
        }

        // The wizard sends them back to the first unfinished step rather than
        // dumping them at step one, so refreshing cannot erase progress.
        return redirect()->route(SetupProgress::firstIncompleteStep($user));
    }

    private function isWizardRoute(?string $routeName): bool
    {
        return in_array($routeName, self::WIZARD_ROUTES, true);
    }
}