<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserAttribution;
use App\Models\UserRole;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * BAGIAN 5 (FASE 8) — pelacakan kunjungan server-side, UTM first/last-touch,
 * pengecualian IP/CIDR dan kill-switch. Plus Modul 5 (FASE 9) statistik akun.
 *
 * Tracking berjalan lewat middleware web, jadi tes murni HTTP: satu GET
 * terhadap halaman publik harus memproduksi satu baris visits.
 */
class VisitorAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => UserRole::SuperAdmin]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->owner);
    }

    public function test_a_public_page_view_is_recorded(): void
    {
        $this->get('/login')->assertOk();

        $this->assertDatabaseCount('visits', 1);
        $visit = Visit::query()->first();

        $this->assertSame('login', $visit->path);
        $this->assertSame('desktop', $visit->device);
        $this->assertNull($visit->user_id);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $visit->ip_hash, 'IP should be stored as an opaque salted hash');
        $this->assertNotSame('127.0.0.1', $visit->ip_hash, 'raw IP must never be stored');
    }

    public function test_a_valid_visit_mints_the_visitor_cookie_and_reuses_it(): void
    {
        $first = $this->get('/login');
        $first->assertOk();

        $cookie = $first->getCookie(VisitService::COOKIE_NAME);
        $this->assertNotNull($cookie, 'visit_sid cookie harus terpasang');

        $sid = $cookie->getValue();
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}$/', $sid);

        $this->withCookie(VisitService::COOKIE_NAME, $sid)->get('/login')->assertOk();

        $this->assertSame(2, Visit::query()->count());
        $this->assertSame(2, Visit::query()->where('session_key', $sid)->count());
    }

    public function test_utm_parameters_are_captured_on_the_visit(): void
    {
        $this->get('/login?utm_source=facebook&utm_medium=cpc&utm_campaign=flash_sale&utm_term=kata&utm_content=a')
            ->assertOk();

        $visit = Visit::query()->first();

        $this->assertSame('facebook', $visit->utm_source);
        $this->assertSame('cpc', $visit->utm_medium);
        $this->assertSame('flash_sale', $visit->utm_campaign);
        $this->assertSame('kata', $visit->utm_term);
        $this->assertSame('a', $visit->utm_content);
    }

    public function test_referrer_is_captured(): void
    {
        $this->get('/login', ['HTTP_REFERER' => 'https://google.com/search?q=money'])->assertOk();

        $this->assertSame('https://google.com/search?q=money', Visit::query()->first()->referrer);
    }

    public function test_authenticated_visit_records_the_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $visit = Visit::query()->first();
        $this->assertSame($user->id, $visit->user_id);
    }

    public function test_bot_user_agents_are_never_tracked(): void
    {
        $this->get('/login', ['HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])->assertOk();
        $this->get('/login', ['HTTP_USER_AGENT' => 'curl/8.1.2'])->assertOk();
        $this->get('/login', ['HTTP_USER_AGENT' => 'Pingdom.com_bot_version_1.4'])->assertOk();

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_non_html_and_error_responses_are_not_tracked(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/robots.txt')->assertOk();
        $this->get('/tidak-ada')->assertNotFound();

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_admin_pages_are_never_tracked(): void
    {
        $this->asAdmin()->get('/admin')->assertOk();

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_tracking_can_be_turned_off_via_setting(): void
    {
        Setting::set('visits.enabled', false);

        $this->get('/login')->assertOk();

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_plain_ip_and_cidr_exclusions_are_honoured(): void
    {
        Setting::set('visits.exclude_ips', "127.0.0.1\n10.0.0.0/8");

        $this->get('/login')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '10.5.6.7'])->get('/login')->assertOk();

        $this->assertDatabaseCount('visits', 0);

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/login')->assertOk();

        $this->assertDatabaseCount('visits', 1);
    }

    public function test_first_login_creates_first_touch_from_utm(): void
    {
        // /register runs `email:rfc,dns`, which cannot resolve offline in CI,
        // so first-touch creation is exercised through real HTTP login instead.
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->post('/login?utm_source=google&utm_medium=organik&utm_campaign=tentang', [
            'username' => $user->username,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $attribution = UserAttribution::query()->first();

        $this->assertNotNull($attribution);
        $this->assertSame('google', $attribution->utm_source);
        $this->assertSame('google', $attribution->last_utm_source);
        $this->assertSame('organik', $attribution->utm_medium);
        $this->assertSame('tentang', $attribution->utm_campaign);
    }

    public function test_second_login_updates_only_last_touch(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        UserAttribution::create([
            'user_id'          => $user->id,
            'utm_source'       => 'google',
            'utm_medium'       => 'organik',
            'utm_campaign'     => 'musim_promo',
            'last_utm_source'  => 'google',
            'last_utm_medium'  => 'organik',
            'last_utm_campaign' => 'musim_promo',
            'first_seen_at'    => now(),
            'last_seen_at'     => now(),
        ]);

        $this->post('/login?utm_source=twitter&utm_medium=social&utm_campaign=tebar', [
            'username' => $user->username,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $attribution = UserAttribution::query()->first();

        $this->assertSame('google', $attribution->utm_source);
        $this->assertSame('musim_promo', $attribution->utm_campaign);
        $this->assertSame('twitter', $attribution->last_utm_source);
        $this->assertSame('social', $attribution->last_utm_medium);
        $this->assertSame('tebar', $attribution->last_utm_campaign);
    }

    public function test_login_without_utm_leaves_attribution_untouched(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('user_attributions', 0);
    }

    public function test_admin_can_open_the_analytics_page(): void
    {
        Visit::create([
            'session_key' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'path'        => '/login',
            'device'      => 'other',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $this->asAdmin()
            ->get('/admin/analitik')
            ->assertOk()
            ->assertSee('Pengunjung Unik')
            ->assertSee('Statistik Akun')
            ->assertSee('Metrik Data')
            ->assertSee('Sumber Kunjungan')
            ->assertSee('Retensi Mingguan')
            ->assertSee('Tampilan Halaman');
    }

    public function test_settings_toggle_updates_tracking_and_is_audited(): void
    {
        $this->asAdmin()
            ->put('/admin/analitik/pengaturan', [
                'visits_enabled' => '0',
                'visits_geo'     => '1',
                'visits_exclude' => '10.0.0.0/8',
            ], ['HTTP_REFERER' => '/admin/analitik'])
            ->assertRedirect('/admin/analitik');

        $this->assertFalse(Setting::get('visits.enabled'));
        $this->assertTrue(Setting::get('visits.geo_enabled'));
        $this->assertSame('10.0.0.0/8', Setting::get('visits.exclude_ips'));

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'analytics.settings_updated']);

        Setting::set('visits.enabled', true);
    }

    public function test_analytics_page_is_admin_only(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/analitik')->assertNotFound();
    }
}