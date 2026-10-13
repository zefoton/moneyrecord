<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use App\Services\DonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Modul 1 — donation & support links.
 *
 * URL-only by locked decision; no file uploads anywhere. The load-bearing
 * assertions here are the visibility switch (a hidden widget must stay hidden)
 * and the escaping of user-entered banner text (a widget must never run
 * admin-supplied HTML on every user's dashboard).
 */
class DonationTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => UserRole::User]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    #[Test]
    public function a_regular_user_cannot_open_the_donation_panel(): void
    {
        $this->actingAs($this->user())->get(route('admin.donasi.index'))->assertNotFound();
    }

    #[Test]
    public function an_admin_can_edit_donation_settings(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.donasi.index'))
            ->assertOk()
            ->assertSee('Tautan Platform');
    }

    #[Test]
    public function saving_persists_settings_and_writes_the_audit_trail(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.donasi.store'), [
            'visible'     => '1',
            'title'       => 'Dukung Server Kami',
            'description' => 'Bantu biaya server bulanan.',
            'icon'        => 'fa-solid fa-hand-holding-heart',
            'platforms'   => [
                ['platform' => 'trakteer', 'url' => 'https://trakteer.id/saya', 'label' => 'Trakteer'],
                ['platform' => 'saweria', 'url' => 'https://saweria.co/saya', 'label' => ''],
            ],
        ], ['HTTP_REFERER' => route('admin.donasi.index')])->assertRedirect(route('admin.donasi.index'));

        $this->assertTrue((bool) Setting::get('donasi.visible'));
        $this->assertSame('Dukung Server Kami', Setting::get('donasi.title'));

        $platforms = Setting::get('donasi.platforms');
        $this->assertCount(2, $platforms);
        $this->assertSame('https://trakteer.id/saya', $platforms[0]['url']);
        // empty label keeps the platform's default label at render time
        $this->assertSame('', $platforms[1]['label']);

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'content.donation_updated']);
        $this->assertDatabaseHas('security_logs', ['event' => 'content.donation_updated']);
    }

    #[Test]
    public function the_widget_is_hidden_when_the_visibility_switch_is_off(): void
    {
        Setting::set('donasi.visible', false, 'donasi');
        Setting::set('donasi.platforms', [
            ['platform' => 'trakteer', 'url' => 'https://trakteer.id/saya', 'label' => ''],
        ], 'donasi');

        $this->assertNull(app(DonationService::class)->widget());

        $this->actingAs($this->user())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Dukung Server Kami');
    }

    #[Test]
    public function the_widget_renders_platform_links_only_when_visible(): void
    {
        Setting::set('donasi.visible', true, 'donasi');
        Setting::set('donasi.title', 'Dukung Server Kami', 'donasi');
        Setting::set('donasi.description', 'Bantu biaya server.', 'donasi');
        Setting::set('donasi.platforms', [
            ['platform' => 'trakteer', 'url' => 'https://trakteer.id/saya', 'label' => 'Traktir Saya'],
            ['platform' => 'patreon', 'url' => 'https://patreon.com/saya', 'label' => ''],
        ], 'donasi');

        $this->actingAs($this->user())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dukung Server Kami')
            ->assertSee('https://trakteer.id/saya', false)
            ->assertSee('Traktir Saya')
            ->assertSee('https://patreon.com/saya', false)
            ->assertSee('Patreon'); // default label for an empty custom label
    }

    #[Test]
    public function banner_text_is_escaped_in_the_widget(): void
    {
        Setting::set('donasi.visible', true, 'donasi');
        Setting::set('donasi.title', '<script>alert(1)</script>Dukung', 'donasi');
        Setting::set('donasi.description', '<img src=x onerror=alert(2)>Dukung kami', 'donasi');
        Setting::set('donasi.platforms', [
            ['platform' => 'saweria', 'url' => 'https://saweria.co/saya', 'label' => ''],
        ], 'donasi');

        $this->actingAs($this->user())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    #[Test]
    public function an_invalid_platform_url_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.donasi.index'))
            ->put(route('admin.donasi.store'), [
                'visible'     => '1',
                'title'       => 'Dukung',
                'description' => 'Terima kasih.',
                'icon'        => 'fa-solid fa-hand-holding-heart',
                'platforms'   => [
                    ['platform' => 'trakteer', 'url' => 'not-a-url', 'label' => ''],
                ],
            ])
            ->assertSessionHasErrors('platforms.0.url');
    }
}