<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Modul 7 (Bagian 4) — SEO & Meta.
 *
 * The panel writes the `seo` settings group; robots.txt/sitemap.xml and the
 * shared seo-head partial read the same keys, so one save changes the public
 * site everywhere at once.
 */
class SeoModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => UserRole::SuperAdmin]);
    }

    private function basePayload(): array
    {
        return [
            'seo_title'        => 'Money Record — Catat Uang Harian',
            'seo_description'  => 'Aplikasi pencatatan keuangan pribadi yang ringkas dan aman.',
            'seo_keywords'     => 'catatan keuangan, uang, budget',
            'seo_og_image'     => 'https://moneyrecord.test/og.png',
            'seo_favicon'      => '',
            'seo_robots_allow' => '1',
            'seo_organization_name' => 'Money Record',
            'seo_organization_url'  => 'https://moneyrecord.test',
            'seo_organization_logo' => 'https://moneyrecord.test/logo.png',
        ];
    }

    public function test_seo_settings_are_saved_and_audited(): void
    {
        $this->actingAs($this->owner)
            ->put('/admin/seo', $this->basePayload(), ['HTTP_REFERER' => '/admin/seo'])
            ->assertRedirect('/admin/seo')
            ->assertSessionHas('success');

        $this->assertSame('Money Record — Catat Uang Harian', Setting::get('seo.title'));
        $this->assertSame('https://moneyrecord.test', Setting::get('seo.organization_url'));
        $this->assertTrue(Setting::get('seo.robots_allow'));

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'seo.config_updated']);
    }

    public function test_disabling_indexing_flips_robots_txt_and_the_page_meta(): void
    {
        $this->actingAs($this->owner)
            ->put('/admin/seo', [...$this->basePayload(), 'seo_robots_allow' => ''], ['HTTP_REFERER' => '/admin/seo'])
            ->assertRedirect('/admin/seo');

        $robots = $this->get('/robots.txt');
        $robots->assertOk();
        $robots->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->assertStringContainsString('Disallow: /', (string) $robots->getContent());

        $landing = $this->get('/');
        $landing->assertOk();
        $this->assertStringContainsString('noindex, nofollow', (string) $landing->getContent());
    }

    public function test_robots_txt_allows_indexing_by_default_and_points_at_the_sitemap(): void
    {
        Setting::set('seo.organization_url', 'https://moneyrecord.test', 'seo');

        $robots = $this->get('/robots.txt');
        $robots->assertOk();
        $body = (string) $robots->getContent();
        $this->assertStringContainsString('Allow: /', $body);
        $this->assertStringContainsString('Sitemap: https://moneyrecord.test/sitemap.xml', $body);
    }

    public function test_sitemap_xml_lists_the_public_pages(): void
    {
        Setting::set('seo.organization_url', 'https://moneyrecord.test', 'seo');

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=utf-8');

        $body = (string) $sitemap->getContent();
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $body);
        $this->assertStringContainsString('<loc>https://moneyrecord.test/</loc>', $body);
        $this->assertStringContainsString('<loc>https://moneyrecord.test/login</loc>', $body);
        $this->assertStringContainsString('<loc>https://moneyrecord.test/help</loc>', $body);
        $this->assertStringContainsString('<loc>https://moneyrecord.test/syarat-ketentuan</loc>', $body);
    }

    public function test_the_landing_and_guest_layouts_emit_the_seo_head(): void
    {
        Setting::set('seo.title', 'Money Record — Catat Uang Harian', 'seo');
        Setting::set('seo.description', 'Ringkas dan aman.', 'seo');
        Setting::set('seo.organization_name', 'Money Record', 'seo');
        Setting::set('seo.organization_url', 'https://moneyrecord.test', 'seo');
        Setting::set('seo.organization_logo', 'https://moneyrecord.test/logo.png', 'seo');

        foreach (['/', '/login'] as $page) {
            $response = $this->get($page);
            $response->assertOk();
            $html = (string) $response->getContent();

            $this->assertStringContainsString('index, follow', $html, $page);
            $this->assertStringContainsString('property="og:title" content="Money Record — Catat Uang Harian"', $html, $page);
            $this->assertStringContainsString('property="og:description" content="Ringkas dan aman."', $html, $page);
            $this->assertStringContainsString('application/ld+json', $html, $page);
            $this->assertStringContainsString('SoftwareApplication', $html, $page);
        }
    }

    public function test_the_app_layout_emits_indexable_meta_for_browsing_users(): void
    {
        Setting::set('seo.description', 'Ringkas dan aman.', 'seo');

        $this->actingAs(User::factory()->create(['role' => UserRole::User]))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('index, follow', false)
            ->assertSee('property="og:title"', false);
    }

    public function test_guest_may_not_edit_seo_settings(): void
    {
        $this->put('/admin/seo', $this->basePayload())->assertRedirect(route('login'));

        $this->assertNull(Setting::get('seo.title'));
    }

    public function test_seo_config_falls_back_to_marketing_defaults_when_empty(): void
    {
        $this->assertSame(Seo::DEFAULT_TITLE, Seo::config()['title']);
        $this->assertTrue(Seo::config()['robots_allow']);

        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'seo.config_updated']);
    }

    public function test_static_robots_file_no_longer_shadows_the_route(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }
}