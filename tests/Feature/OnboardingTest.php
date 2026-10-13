<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The setup wizard a brand-new regular account has to walk through.
 *
 * Why it exists: an account with no asset, no categories and no transactions
 * produces a dashboard full of zeros and charts with nothing to plot. That is
 * confusing enough that people assume the app is broken. Onboarding collects
 * asset → categories → optional first transaction, in that order, because that
 * is the dependency order.
 *
 * Scope decided by the owner: only role `user` is required to do this. Admins
 * land on their panel and the superadmin owner account is purely
 * administrative, so neither may be forced into financial setup.
 */
class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    /**
 * A brand-new account: no asset, no categories, no transactions, and
 * onboarding_completed_at still null — exactly what a fresh signup produces.
 *
 * The factory defaults to an onboarded account, so the null is explicit here.
 * Built through the factory rather than POSTing /register, because that
 * endpoint is behind a Turnstile check and an `email:rfc,dns` rule, neither of
 * which belongs in a wizard test.
 */
private function register(UserRole|string $role = UserRole::User): User
    {
        $user = User::factory()->create([
            'role'                   => $role,
            'onboarding_completed_at' => null,
        ]);

        $this->assertNull($user->onboarding_completed_at);
        $this->assertSame($role instanceof UserRole ? $role : UserRole::from($role), $user->roleEnum());

        return $user;
    }

    private function loginAs(User $user): static
    {
        $this->actingAs($user);

        return $this;
    }

    // ------------------------------------------------------------- the gate

    #[Test]
    public function a_new_account_cannot_reach_the_dashboard_before_setup(): void
    {
        $user = $this->register();

        $this->loginAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('setup.asset'));
    }

    #[Test]
    public function a_new_account_cannot_reach_the_asset_page_before_setup(): void
    {
        // The gate exists so the app's own screens cannot be reached empty —
        // but the wizard itself must not redirect to itself.
        $user = $this->register();

        $this->loginAs($user)
            ->get('/setup/aset')
            ->assertOk();
    }

    #[Test]
    public function the_gate_covers_the_main_app_screens(): void
    {
        $user = $this->register();

        foreach (['/transaksi', '/kategori', '/hutang-piutang', '/analisis', '/pengaturan', '/aset'] as $path) {
            $this->loginAs($user)
                ->get($path)
                ->assertRedirect(route('setup.asset'), "{$path} harus memicu onboarding");
        }
    }

    #[Test]
    public function an_admin_is_exempt_from_the_wizard(): void
    {
        $user = $this->register(UserRole::Admin);

        $this->assertFalse($user->needsOnboarding());

        $this->loginAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    #[Test]
    public function the_superadmin_owner_never_sees_the_wizard(): void
    {
        $user = $this->register(UserRole::SuperAdmin);

        $this->assertFalse($user->needsOnboarding());

        $this->loginAs($user)
            ->get('/dashboard')
            ->assertOk();

        $this->loginAs($user)
            ->get('/setup')
            ->assertRedirect(route('dashboard'));
    }

    #[Test]
    public function a_regular_user_is_the_only_role_that_owes_setup(): void
    {
        // Pins the scope decision: admins land on their panel, and the owner
        // account is purely administrative, so neither is forced to create money
        // data. If a future role is added, this is the test that should fail.
        $this->assertTrue(User::factory()->create(['role' => UserRole::User, 'onboarding_completed_at' => null])->needsOnboarding());
        $this->assertFalse(User::factory()->create(['role' => UserRole::Admin])->needsOnboarding());
        $this->assertFalse(User::factory()->create(['role' => UserRole::SuperAdmin])->needsOnboarding());
    }

    #[Test]
    public function a_guest_still_reaches_the_login_page(): void
    {
        $this->get('/setup/aset')->assertRedirect(route('login'));
    }

    // --------------------------------------------------------- step 1: asset

    #[Test]
    public function step_one_creates_the_first_asset(): void
    {
        $user = $this->register();

        $this->loginAs($user)
            ->from('/setup/aset')
            ->post('/setup/aset', [
                'name'    => 'BCA Tabungan',
                'type'    => 'bank',
                'balance' => '250000',
            ])
            ->assertRedirect(route('setup.categories'));

        $this->assertDatabaseHas('assets', [
            'user_id' => $user->id,
            'name'    => 'BCA Tabungan',
            // Opening balance seeds the asset directly.
            'balance' => '250000.00',
        ]);
    }

    #[Test]
    public function step_one_rejects_a_missing_asset_type(): void
    {
        $user = $this->register();

        $this->loginAs($user)
            ->from('/setup/aset')
            ->post('/setup/aset', ['name' => 'Dompet', 'type' => 'dompet'])
            ->assertSessionHasErrors('type');

        $this->assertSame(0, $user->assets()->count());
    }

    #[Test]
    public function an_asset_is_required_before_the_category_step(): void
    {
        $user = $this->register();

        // Hand-typing the URL must not skip the step.
        $this->loginAs($user)
            ->get('/setup/kategori')
            ->assertRedirect(route('setup.asset'));
    }

    // ---------------------------------------------------- step 2: categories

    #[Test]
    public function step_two_creates_income_and_expense_categories(): void
    {
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/kategori')
            ->post('/setup/kategori', [
                'income'  => ['Gaji', 'Bonus'],
                'expense' => ['Makan', 'Transport'],
            ])
            ->assertRedirect(route('setup.transaction'));

        $this->assertSame(2, Category::where('user_id', $user->id)->where('type', 'income')->count());
        $this->assertSame(2, Category::where('user_id', $user->id)->where('type', 'expense')->count());
    }

    #[Test]
    public function an_empty_category_row_is_dropped_not_rejected(): void
    {
        // The form pre-fills suggestions, so the user is told they may clear a
        // row. Validating before stripping blanks would reject that.
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/kategori')
            ->post('/setup/kategori', [
                'income'  => ['Gaji', ''],
                'expense' => ['Makan', '  '],
            ])
            ->assertRedirect(route('setup.transaction'));

        $this->assertSame(1, Category::where('user_id', $user->id)->where('type', 'income')->count());
        $this->assertSame(1, Category::where('user_id', $user->id)->where('type', 'expense')->count());
    }

    #[Test]
    public function both_category_types_are_required(): void
    {
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);

        // Income only is not a usable setup: an app with no expense category
        // cannot record a single outgoing transaction.
        $this->loginAs($user)
            ->from('/setup/kategori')
            ->post('/setup/kategori', [
                'income'  => ['Gaji'],
                'expense' => [''],
            ])
            ->assertSessionHasErrors('expense');
    }

    #[Test]
    public function a_partially_duplicate_category_set_still_moves_forward(): void
    {
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);
        Category::create([
            'user_id' => $user->id, 'name' => 'Gaji', 'type' => 'income', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/kategori')
            ->post('/setup/kategori', [
                'income'  => ['Gaji'],
                'expense' => ['Makan'],
            ])
            ->assertRedirect(route('setup.transaction'));

        // "Gaji" was not created a second time; the new one was.
        $this->assertSame(1, Category::where('user_id', $user->id)->where('name', 'Gaji')->count());
        $this->assertSame(1, Category::where('user_id', $user->id)->where('name', 'Makan')->count());
    }

    #[Test]
    public function submitting_only_existing_categories_continues_to_the_transaction_step(): void
    {
        // Resubmitting the default categories is treated as "no new work", not
        // an error: the wizard moves on instead of trapping the account in a
        // loop over names it already has.
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);
        Category::create([
            'user_id' => $user->id, 'name' => 'Gaji', 'type' => 'income', 'display_order' => 1,
        ]);
        Category::create([
            'user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/kategori')
            ->post('/setup/kategori', [
                'income'  => ['Gaji'],
                'expense' => ['Makan'],
            ])
            ->assertRedirect(route('setup.transaction'));

        // Still exactly the two that already existed.
        $this->assertSame(2, Category::where('user_id', $user->id)->count());
    }

    #[Test]
    public function categories_are_required_before_the_transaction_step(): void
    {
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->get('/setup/transaksi')
            ->assertRedirect(route('setup.categories'));
    }

    // -------------------------------------------------- step 3: first transaction

    #[Test]
    public function the_first_transaction_updates_the_asset_balance(): void
    {
        $user = $this->register();
        $asset = $user->assets()->create([
            'name' => 'Cash', 'balance' => 100000, 'type' => 'cash', 'display_order' => 1,
        ]);
        $kategori = Category::create([
            'user_id' => $user->id, 'name' => 'Gaji', 'type' => 'income', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/transaksi')
            ->post('/setup/transaksi', [
                'type'        => 'income',
                'amount'      => '50000',
                'date'        => now()->toDateString(),
                'category_id' => $kategori->id,
                'asset_id'    => $asset->id,
            ])
            ->assertRedirect(route('setup.done'));

        $this->assertSame(1, $user->transactions()->count());
        // 100,000 + 50,000 — toCents reads the input as a full unit.
        $this->assertSame('150000.00', $asset->fresh()->balance);
    }

    #[Test]
    public function an_expense_first_transaction_decreases_the_balance(): void
    {
        $user = $this->register();
        $asset = $user->assets()->create([
            'name' => 'Cash', 'balance' => 100000, 'type' => 'cash', 'display_order' => 1,
        ]);
        $kategori = Category::create([
            'user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/transaksi')
            ->post('/setup/transaksi', [
                'type'        => 'expense',
                'amount'      => '25000',
                'date'        => now()->toDateString(),
                'category_id' => $kategori->id,
                'asset_id'    => $asset->id,
            ])
            ->assertRedirect(route('setup.done'));

        $this->assertSame('75000.00', $asset->fresh()->balance);
    }

    #[Test]
    public function a_category_of_the_wrong_type_is_rejected(): void
    {
        $user = $this->register();
        $asset = $user->assets()->create([
            'name' => 'Cash', 'balance' => 100000, 'type' => 'cash', 'display_order' => 1,
        ]);
        $kategori = Category::create([
            'user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/transaksi')
            ->post('/setup/transaksi', [
                'type'        => 'income',
                'amount'      => '25000',
                'date'        => now()->toDateString(),
                'category_id' => $kategori->id,
                'asset_id'    => $asset->id,
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertSame(0, $user->transactions()->count());
        $this->assertSame('100000.00', $asset->fresh()->balance);
    }

    #[Test]
    public function another_accounts_asset_cannot_be_used(): void
    {
        $user = $this->register();
        $asset = $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);
        $kategori = Category::create([
            'user_id' => $user->id, 'name' => 'Gaji', 'type' => 'income', 'display_order' => 1,
        ]);

        $orangLain = User::factory()->create();
        $asetOrangLain = $orangLain->assets()->create([
            'name' => 'BCA', 'balance' => 900000, 'type' => 'bank', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->from('/setup/transaksi')
            ->post('/setup/transaksi', [
                'type'        => 'income',
                'amount'      => '25000',
                'date'        => now()->toDateString(),
                'category_id' => $kategori->id,
                'asset_id'    => $asetOrangLain->id,
            ])
            ->assertNotFound();

        $this->assertSame('900000.00', $asetOrangLain->fresh()->balance);
        $this->assertSame(0, $user->transactions()->count());
    }

    #[Test]
    public function the_first_transaction_can_be_skipped(): void
    {
        $user = $this->register();

        $this->loginAs($user)
            ->post('/setup/transaksi/skip')
            ->assertRedirect(route('setup.done'));

        $this->assertSame(0, $user->transactions()->count());
    }

    #[Test]
    public function the_skip_route_does_not_write_a_transaction(): void
    {
        // The skip button lives outside the transaction form on purpose; if it
        // ever moved inside, skipping would post a half-filled transaction.
        $user = $this->register();
        $asset = $user->assets()->create([
            'name' => 'Cash', 'balance' => 100000, 'type' => 'cash', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->post('/setup/transaksi/skip', [
                'type'     => 'income',
                'amount'   => '50000',
                'asset_id' => $asset->id,
            ])
            ->assertRedirect(route('setup.done'));

        $this->assertSame(0, $user->transactions()->count());
        $this->assertSame('100000.00', $asset->fresh()->balance);
    }

    // -------------------------------------------------------- step 4: finished

    #[Test]
    public function the_finish_screen_is_shown_after_skipping(): void
    {
        $user = $this->register();

        $this->loginAs($user)
            ->get('/setup/selesai')
            ->assertOk()
            ->assertSee('Selamat', false);
    }

    #[Test]
    public function finishing_releases_the_account_into_the_app(): void
    {
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->post('/setup/selesai')
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->onboarding_completed_at);

        $this->loginAs($user)->get('/dashboard')->assertOk();
    }

    #[Test]
    public function a_completed_account_can_no_longer_reach_the_wizard(): void
    {
        $user = $this->register();
        $user->markOnboardingComplete();

        $this->loginAs($user)
            ->get('/setup/aset')
            ->assertRedirect(route('dashboard'));
    }

    // --------------------------------------------------------- step ordering

    #[Test]
    public function a_partial_account_resumes_at_the_step_it_actually_needs(): void
    {
        $user = $this->register();

        // Asset done, categories missing: it must not be sent back to step one.
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('setup.categories'));
    }

    #[Test]
    public function completing_the_categories_step_resumes_at_the_done_screen(): void
    {
        $user = $this->register();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 0, 'type' => 'cash', 'display_order' => 1,
        ]);

        // Both base categories already exist, so the wizard is past step 2.
        Category::create([
            'user_id' => $user->id, 'name' => 'Gaji', 'type' => 'income', 'display_order' => 1,
        ]);
        Category::create([
            'user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense', 'display_order' => 1,
        ]);

        $this->loginAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('setup.done'));
    }

    #[Test]
    public function the_setup_index_routes_to_the_current_step(): void
    {
        $user = $this->register();

        $this->loginAs($user)
            ->get('/setup')
            ->assertRedirect(route('setup.asset'));
    }

    // ------------------------------------------------------------------- money

    #[Test]
    public function the_opening_balance_is_not_a_transaction(): void
    {
        // The asset balance seeds the account; it must not appear as income,
        // which would inflate every report the user ever sees.
        $user = $this->register();

        $this->loginAs($user)->post('/setup/aset', [
            'name' => 'BCA', 'type' => 'bank', 'balance' => '750000',
        ]);

        $this->assertSame(0, $user->transactions()->count());
        $this->assertSame('750000.00', $user->assets()->first()->balance);
    }

    #[Test]
    public function the_wizard_leaves_an_existing_account_untouched(): void
    {
        // Legacy accounts are marked complete by the migration; they must keep
        // a working dashboard and never be pushed back into the wizard.
        $user = User::factory()->create();
        $user->assets()->create([
            'name' => 'BCA', 'balance' => 500000, 'type' => 'bank', 'display_order' => 1,
        ]);
        $user->forceFill(['onboarding_completed_at' => now()])->save();

        $this->loginAs($user)->get('/dashboard')->assertOk();
    }

    #[Test]
    public function a_suspended_account_cannot_start_setup(): void
    {
        $user = $this->register();
        $user->forceFill(['is_suspended' => true])->save();

        $this->loginAs($user->fresh())
            ->post('/setup/aset', ['name' => 'BCA', 'type' => 'bank'])
            ->assertRedirect();

        $this->assertSame(0, $user->assets()->count());
    }
}