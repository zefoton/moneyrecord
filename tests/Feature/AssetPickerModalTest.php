<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The dashboard asset picker, and modals generally.
 *
 * Regression cover for a real incident: every modal rendered open on page load
 * and could not be dismissed. Three separate causes, all in this file's scope:
 *
 *  1. `.modal-backdrop` sets `display: grid`, which beats the user-agent's
 *     `[hidden] { display: none }` rule — so the `hidden` attribute did nothing
 *     and all nine modals in the app showed up immediately.
 *  2. The dashboard trigger used `id="open-asset-picker"`, but the runtime only
 *     binds `[data-open-modal]`, so "Pilih Aset" could never re-open it.
 *  3. "Pilih semua" / "Kosongkan" had no click handler at all.
 *
 * The CSS half cannot be asserted from PHP, so the stylesheet is checked
 * textually — the served file is public/css/app.css, not resources/css/app.css.
 */
class AssetPickerModalTest extends TestCase
{
    use RefreshDatabase;

    private function dashboardHtml(): string
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return (string) $this->get(route('dashboard'))->getContent();
    }

    #[Test]
    public function the_hidden_attribute_actually_hides_a_modal_backdrop(): void
    {
        // The regression: without this rule the browser shows the dialog on load.
        foreach (['public/css/app.css', 'resources/css/app.css'] as $sheet) {
            $css = (string) file_get_contents(base_path($sheet));

            $this->assertMatchesRegularExpression(
                '/\[hidden\]\s*\{[^}]*display:\s*none\s*!important/',
                $css,
                "{$sheet} must force [hidden] to display:none, or .modal-backdrop's "
                .'own display reopens every dialog on load.'
            );
        }
    }

    #[Test]
    public function the_served_stylesheet_is_the_one_carrying_the_fix(): void
    {
        // public/css/app.css is what the layout links; resources/css/app.css is
        // not served, so a fix applied only to the latter would change nothing.
        //
        // The link is asserted through AssetUrl rather than a literal asset()
        // call because nginx serves it with `expires 1y` + `immutable`: a bare
        // URL stays frozen in the browser and on the Cloudflare edge for a
        // year, which is precisely how this fix shipped green and never
        // reached users. See StaticAssetVersioningTest.
        $layout = (string) file_get_contents(base_path('resources/views/layouts/app.blade.php'));

        $this->assertStringContainsString("AssetUrl::of('css/app.css')", $layout);
        $this->assertStringNotContainsString("asset('css/app.css')", $layout);
        $this->assertMatchesRegularExpression(
            '/\[hidden\]\s*\{[^}]*display:\s*none\s*!important/',
            (string) file_get_contents(public_path('css/app.css'))
        );
    }

    #[Test]
    public function the_asset_picker_is_hidden_until_it_is_opened(): void
    {
        $html = $this->dashboardHtml();

        $this->assertStringContainsString('id="asset-picker" hidden', $html);
    }

    #[Test]
    public function the_pilih_aset_button_uses_the_binding_the_runtime_actually_listens_for(): void
    {
        // The runtime binds [data-open-modal]; a bare id attribute is inert.
        $this->assertStringContainsString('data-open-modal="asset-picker"', $this->dashboardHtml());
    }

    #[Test]
    public function the_bulk_toggle_buttons_have_a_handler_in_the_runtime(): void
    {
        $js = (string) file_get_contents(public_path('js/app.js'));

        $this->assertStringContainsString('data-select-all', $js);
        $this->assertStringContainsString('data-asset-checkbox', $js);
    }

    #[Test]
    public function the_asset_picker_posts_to_the_selection_route(): void
    {
        $user = User::factory()->create();

        // AssetFactory::definition() is empty, so the model has to be built by
        // hand — and without an asset the view renders the empty branch, which
        // contains no checkboxes to assert on.
        Asset::create([
            'user_id' => $user->id,
            'name' => 'Dompet Tunai',
            'balance' => 250000,
            'type' => AssetType::Cash->value,
        ]);

        $this->actingAs($user);
        $html = (string) $this->get(route('dashboard'))->getContent();

        $this->assertStringContainsString(route('assets.selected'), $html);
        $this->assertStringContainsString('data-asset-checkbox', $html);
        $this->assertStringContainsString('name="assets[]"', $html);
    }

    #[Test]
    public function every_modal_backdrop_in_the_app_ships_with_the_hidden_attribute(): void
    {
        // Nine modals across six views; a missing `hidden` would strand the user
        // on an un-dismissable dialog.
        $views = base_path('resources/views');
        $found = 0;

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());

            foreach (explode('<div', $source) as $chunk) {
                if (! str_contains($chunk, 'class="modal-backdrop"')) {
                    continue;
                }

                $found++;
                $this->assertStringContainsString(
                    'hidden',
                    substr($chunk, 0, 200),
                    basename($file->getPathname()).' has a modal-backdrop without `hidden`.'
                );
            }
        }

        $this->assertGreaterThan(0, $found, 'Expected to find at least one modal-backdrop.');
    }
}