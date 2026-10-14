<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Models\UserRole;
use App\Support\CategoryTemplates;
use App\Support\CurrencyCatalog;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Modul 3 — master data.
 *
 * Load-bearing assertions: a fresh account gets the default categories WITH
 * icons/colors, the wizard pre-fills from those real rows (so continuing is a
 * no-op), ad-hoc categories inherit the palette, and the currency master
 * re-skins `Money::rupiah` app-wide while the default stays "Rp …".
 */
class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => UserRole::User]);
    }

    #[Test]
    public function a_new_account_is_seeded_with_iconed_default_categories(): void
    {
        $user = $this->user();
        CategoryTemplates::seedFor($user);

        $counts = $user->categories()
            ->reorder()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $this->assertSame(3, (int) ($counts['income'] ?? 0));
        $this->assertSame(3, (int) ($counts['expense'] ?? 0));

        // every seeded row carries an icon + colour (1.3.1 / 1.3.3)
        $this->assertSame(6, $user->categories()->whereNotNull('icon')->whereNotNull('color')->count());
        $this->assertSame('fa-solid fa-sack-dollar', $user->categories()->where('name', 'Gaji')->value('icon'));
        $this->assertSame('#10b981', $user->categories()->where('name', 'Gaji')->value('color'));
    }

    private function onboardingUser(): User
    {
        return User::factory()->create([
            'role'                   => UserRole::User,
            'onboarding_completed_at' => null,
        ]);
    }

    #[Test]
    public function the_wizard_skips_categories_when_defaults_exist_only(): void
    {
        // A registration-time account has an asset + both category types, so
        // the wizard auto-skips the categories screen (1.3.2: defaults replace
        // manual input).
        $user = $this->onboardingUser();
        \App\Models\Asset::factory()->create([
            'user_id' => $user->id,
            'name'    => 'Cash',
            'balance' => 0,
            'type'    => \App\Models\AssetType::Cash->value,
        ]);
        CategoryTemplates::seedFor($user);

        $this->actingAs($user)
            ->get(route('setup.categories'))
            ->assertRedirect(route('setup.transaction'));

        $this->assertSame(6, $user->categories()->count());
    }

    #[Test]
    public function the_wizard_prefills_existing_names_and_created_rows_get_the_palette(): void
    {
        // A partial attempt (asset + income only) still shows the categories
        // screen, prefilled from the user's real rows rather than hardcoded text.
        $user = $this->onboardingUser();
        \App\Models\Asset::factory()->create([
            'user_id' => $user->id,
            'name'    => 'Cash',
            'balance' => 0,
            'type'    => \App\Models\AssetType::Cash->value,
        ]);
        Category::create([
            'user_id'       => $user->id,
            'name'          => 'Gaji',
            'type'          => 'income',
            'icon'          => 'fa-solid fa-sack-dollar',
            'color'         => '#10b981',
            'display_order' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('setup.categories'))
            ->assertOk()
            ->assertSee('value="Gaji"', false)
            ->assertSee('value="Makan &amp; Minum"', false);
    }

    #[Test]
    public function a_custom_category_inherits_the_palette_icon_and_color(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Sewa Kos',
            'type' => 'expense',
        ])->assertRedirect();

        $cat = $user->categories()->where('name', 'Sewa Kos')->firstOrFail();
        $this->assertNotNull($cat->icon);
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $cat->color);
        $this->assertContains($cat->icon, [
            CategoryTemplates::paletteAt('expense', 0)['icon'],
            CategoryTemplates::paletteAt('expense', 1)['icon'],
            CategoryTemplates::paletteAt('expense', 2)['icon'],
        ]);
    }

    #[Test]
    public function an_explicit_icon_and_color_are_saved_and_an_invalid_color_is_rejected(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('categories.store'), [
            'name'  => 'Gaming',
            'type'  => 'expense',
            'icon'  => 'fa-solid fa-gamepad',
            'color' => '#ec4899',
        ])->assertRedirect();

        $cat = $user->categories()->where('name', 'Gaming')->firstOrFail();
        $this->assertSame('fa-solid fa-gamepad', $cat->icon);
        $this->assertSame('#ec4899', $cat->color);

        $this->actingAs($user)->post(route('categories.store'), [
            'name'  => 'Buruk',
            'type'  => 'expense',
            'color' => 'red',
        ])->assertSessionHasErrors('color');
    }

    #[Test]
    public function editing_a_category_preserves_existing_icon_when_none_sent(): void
    {
        $user = $this->user();
        $cat = Category::create([
            'user_id'       => $user->id,
            'name'          => 'Gaji',
            'type'          => 'income',
            'icon'          => 'fa-solid fa-sack-dollar',
            'color'         => '#10b981',
            'display_order' => 1,
        ]);

        $this->actingAs($user)->put(route('categories.update', $cat), [
            'name' => 'Gaji Tetap',
            'type' => 'income',
        ])->assertRedirect();

        $cat->refresh();
        $this->assertSame('Gaji Tetap', $cat->name);
        $this->assertSame('fa-solid fa-sack-dollar', $cat->icon);
        $this->assertSame('#10b981', $cat->color);
    }

    #[Test]
    public function the_categories_page_renders_icon_chips(): void
    {
        $user = $this->user();
        Category::create([
            'user_id'       => $user->id,
            'name'          => 'Gaji',
            'type'          => 'income',
            'icon'          => 'fa-solid fa-sack-dollar',
            'color'         => '#10b981',
            'display_order' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('fa-solid fa-sack-dollar');
    }

    #[Test]
    public function currency_defaults_to_rupiah_in_front(): void
    {
        $this->assertSame('Rp 1.234.567', Money::rupiah(1234567));
        $this->assertSame('Rp 1.234.567', Money::rupiah('1234567'));
        $this->assertSame('-Rp 500', Money::rupiah(-500));
        $this->assertSame('1.234', Money::rupiah(1234, false));
    }

    #[Test]
    public function switching_currency_reshapes_the_symbol_app_wide(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put(route('settings.currency'), [
            'currency_code' => 'USD',
        ], ['HTTP_REFERER' => route('settings.index')])->assertRedirect(route('settings.index'));

        $this->assertSame('$ 1.234.567', Money::rupiah(1234567));

        $this->actingAs($user)->put(route('settings.currency'), [
            'currency_code' => 'EUR',
            'symbol_before' => '',
        ], ['HTTP_REFERER' => route('settings.index')])->assertRedirect(route('settings.index'));

        $this->assertSame('1.234.567 €', Money::rupiah(1234567));

        // invalid code is rejected
        $this->actingAs($user)->put(route('settings.currency'), [
            'currency_code' => 'XXX',
        ], ['HTTP_REFERER' => route('settings.index')])->assertSessionHasErrors('currency_code');

        // and IDR restores the canonical format
        $this->actingAs($user)->put(route('settings.currency'), [
            'currency_code' => 'IDR',
        ], ['HTTP_REFERER' => route('settings.index')]);
        $this->assertSame('Rp 1.234.567', Money::rupiah(1234567));
    }

    #[Test]
    public function only_whitelisted_currencies_exist(): void
    {
        $codes = CurrencyCatalog::codes();
        $this->assertContains('IDR', $codes);
        $this->assertContains('USD', $codes);
        $this->assertNotContains('BTC', $codes);
        $this->assertSame('Rp', CurrencyCatalog::find('IDR')['symbol']);
        $this->assertNull(CurrencyCatalog::find('XYZ'));
    }
}