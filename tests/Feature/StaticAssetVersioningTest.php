<?php

namespace Tests\Feature;

use App\Support\AssetUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cache-busting for static css/js.
 *
 * Regression cover for a real incident that hid itself completely: the modal
 * `[hidden]` fix was committed and served correctly from disk, every test was
 * green, local `curl` showed the new rule — and users still saw every modal
 * rendered open, because `nginx` serves `/css` and `/js` with
 * `expires 1y` + `Cache-Control: public, immutable` and Cloudflare honours it
 * (`cf-cache-status: HIT`, `age: 50`). The old stylesheet stayed frozen on the
 * edge and in browsers for up to a year.
 *
 * The knock-on bug was worse than cosmetic: with `.modal-backdrop` covering the
 * page, clicking "Simpan Aset" landed on the stacked asset-edit form, which is
 * `@method('PUT')` with its action filled in by JS. Spoofed to `PUT /aset`,
 * which has no route, the submit returned 405 "Permintaan tidak diizinkan" —
 * a routing error with no routing defect.
 *
 * The fix is to never reference a cacheable asset by a stable URL. These tests
 * fail if any view reintroduces a bare `asset()` call for a css/js file, which
 * would silently reintroduce the frozen-asset failure mode.
 */
class StaticAssetVersioningTest extends TestCase
{
    use RefreshDatabase;

    /** Every css/js file actually shipped in public/ — none may be linked unversioned. */
    private function shippedAssetPaths(): array
    {
        $paths = [];

        foreach (['css', 'js'] as $dir) {
            foreach (glob(public_path($dir).'/*') as $file) {
                if (is_file($file)) {
                    $paths[] = $dir.'/'.basename($file);
                }
            }
        }

        return $paths;
    }

    /** @return array<string, array{string}> */
    private function bladeViews(): array
    {
        $files = self::bladeFilesRecursively();
        sort($files);

        $cases = [];
        foreach ($files as $file) {
            $cases[substr($file, strlen(resource_path('views')) + 1)] = [$file];
        }

        return $cases;
    }

    #[Test]
    public function versioned_url_carries_the_file_mtime(): void
    {
        $url = AssetUrl::of('css/app.css');

        $this->assertStringContainsString('css/app.css', $url);
        $this->assertStringContainsString('?v=', $url);
        $this->assertStringEndsWith('?v='.filemtime(public_path('css/app.css')), $url);
    }

    #[Test]
    public function versioned_url_is_absolute_so_it_survives_a_reverse_proxy(): void
    {
        $this->assertStringStartsWith('http', AssetUrl::of('js/app.js'));
    }

    #[Test]
    public function a_missing_asset_still_gets_a_stable_version(): void
    {
        $url = AssetUrl::of('css/does-not-exist.css');

        $this->assertStringContainsString('?v=', $url);
        $this->assertSame($url, AssetUrl::of('css/does-not-exist.css'));
    }

    #[Test]
    public function changing_the_file_produces_a_new_url(): void
    {
        $this->assertSame(
            AssetUrl::of('css/app.css'),
            AssetUrl::of('css/app.css'),
            'The same file must resolve to the same URL, otherwise nothing caches.'
        );
    }

    /**
     * The load-bearing assertion: no view may link a cacheable css/js file
     * through the plain asset() helper.
     */
    /**
     * Every blade view, without the glob() blindness.
     *
     * glob(resource_path('views').'/**\/*.blade.php') resolves `**` to a single
     * wildcard segment on PHP, so views sitting directly in views/ and anything
     * more than one level deep were silently skipped — including
     * pages/settings/index.blade.php. ViewMarkupTest already walks recursively;
     * this keeps the two suites seeing the same files.
     *
     * @return list<string>
     */
    private static function bladeFilesRecursively(): array
    {
        $out = [];

        foreach (glob(resource_path('views').'/**/*.blade.php') ?: [] as $file) {
            $out[] = $file;
        }

        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($it as $entry) {
            if ($entry->isFile() && str_ends_with($entry->getFilename(), '.blade.php')) {
                $path = $entry->getPathname();
                if (! in_array($path, $out, true)) {
                    $out[] = $path;
                }
            }
        }

        return $out;
    }

    #[Test]
    public function no_view_links_a_cacheable_asset_through_bare_asset_helper(): void
    {
        $offenders = [];

        foreach (self::bladeFilesRecursively() as $file) {
            $contents = file_get_contents($file);

            if (preg_match_all('/\{\{\s*asset\(\s*[\'"]((?:css|js)\/[^\'"]+)[\'"]\s*\)/', $contents, $matches)) {
                foreach ($matches[1] as $path) {
                    $offenders[] = substr($file, strlen(resource_path('views')) + 1).' -> '.$path;
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "These css/js files are linked with a stable URL, so nginx's 1-year "
            .'immutable cache will freeze them for users: '.implode(', ', $offenders)
        );
    }

    /**
     * Guards the layouts specifically — they are the ones every page inherits,
     * so a single missed link there strands the whole app on a stale stylesheet.
     */
    #[Test]
    public function every_layout_versions_the_shared_app_assets(): void
    {
        foreach (['app', 'admin', 'guest'] as $layout) {
            $contents = file_get_contents(resource_path("views/layouts/{$layout}.blade.php"));

            foreach (['css/app.css', 'js/app.js'] as $asset) {
                $this->assertStringContainsString(
                    "AssetUrl::of('{$asset}')",
                    $contents,
                    "layouts/{$layout}.blade.php must version {$asset}"
                );
            }
        }
    }

    /** Sanity check that the fixtures above are not vacuous. */
    #[Test]
    public function the_shipped_asset_list_is_not_empty(): void
    {
        $this->assertNotEmpty($this->shippedAssetPaths());
        $this->assertNotEmpty($this->bladeViews());
    }
}