<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use App\Services\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BotProtectionTest extends TestCase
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

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => UserRole::SuperAdmin]);
    }

    #[Test]
    public function regular_user_cannot_access_bot_protection_settings(): void
    {
        $this->actingAs($this->user())
            ->get(route('admin.sistem.bot-protection.index'))
            ->assertNotFound();
    }

    #[Test]
    public function staff_admin_cannot_access_bot_protection_settings(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.sistem.bot-protection.index'))
            ->assertNotFound();
    }

    #[Test]
    public function superadmin_can_access_bot_protection_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->get(route('admin.sistem.bot-protection.index'))
            ->assertOk()
            ->assertSee('Bot Protection')
            ->assertSee('Cloudflare Turnstile');
    }

    #[Test]
    public function superadmin_can_update_bot_protection_configuration(): void
    {
        $superadmin = $this->superAdmin();

        $response = $this->actingAs($superadmin)
            ->put(route('admin.sistem.bot-protection.update'), [
                'enabled'             => '1',
                'mode'                => 'develop',
                'site_key'            => '0x4AAAAAAATestSiteKey',
                'secret_key'          => '0x4AAAAAAATestSecretKey',
                'previous_secret_key' => '0x4AAAAAAATestPrevSecretKey',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->assertTrue((bool) Setting::get('turnstile.enabled'));
        $this->assertSame('develop', Setting::get('turnstile.mode'));
        $this->assertSame('0x4AAAAAAATestSiteKey', Setting::get('turnstile.site_key'));
        $this->assertSame('0x4AAAAAAATestSecretKey', Setting::get('turnstile.secret_key'));
        $this->assertSame('0x4AAAAAAATestPrevSecretKey', Setting::get('turnstile.previous_secret_key'));
    }

    #[Test]
    public function production_mode_requires_keys_when_enabled(): void
    {
        Setting::set('turnstile.secret_key', '', 'security');
        $superadmin = $this->superAdmin();

        $response = $this->actingAs($superadmin)
            ->put(route('admin.sistem.bot-protection.update'), [
                'enabled'    => '1',
                'mode'       => 'production',
                'site_key'   => '',
                'secret_key' => '',
            ]);

        $response->assertSessionHas('error');
    }

    #[Test]
    public function superadmin_can_clear_previous_secret_key(): void
    {
        Setting::set('turnstile.previous_secret_key', 'old_previous_key', 'security');

        $superadmin = $this->superAdmin();

        $this->actingAs($superadmin)
            ->put(route('admin.sistem.bot-protection.update'), [
                'enabled'               => '1',
                'mode'                  => 'develop',
                'site_key'              => 'test_site',
                'clear_previous_secret' => '1',
            ]);

        $this->assertSame('', (string) Setting::get('turnstile.previous_secret_key'));
    }

    #[Test]
    public function turnstile_service_respects_disabled_state(): void
    {
        Setting::set('turnstile.enabled', false, 'security');
        $service = app(TurnstileService::class);

        $res = $service->verify(null);
        $this->assertTrue($res['success']);
        $this->assertStringContainsString('dinonaktifkan', $res['message']);
    }

    #[Test]
    public function turnstile_service_can_skip_in_develop_mode(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'develop', 'security');
        $service = app(TurnstileService::class);

        // Blank token is skipped in develop mode
        $res = $service->verify('');
        $this->assertTrue($res['success']);
        $this->assertStringContainsString('dilewati', $res['message']);
    }

    #[Test]
    public function turnstile_service_strictly_enforces_token_in_production_mode(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'production', 'security');
        $service = app(TurnstileService::class);

        // Blank token fails in production mode
        $res = $service->verify('');
        $this->assertFalse($res['success']);
        $this->assertStringContainsString('belum dilakukan', $res['message']);
    }

    #[Test]
    public function turnstile_service_falls_back_to_previous_secret_key_on_rotation(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'production', 'security');
        Setting::set('turnstile.secret_key', 'new_secret', 'security');
        Setting::set('turnstile.previous_secret_key', 'old_secret', 'security');

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => function ($request) {
                $secret = $request['secret'];
                if ($secret === 'old_secret') {
                    return Http::response(['success' => true, 'hostname' => 'moneyrecord.id'], 200);
                }
                return Http::response(['success' => false, 'error-codes' => ['invalid-input-response']], 200);
            },
        ]);

        $service = app(TurnstileService::class);
        $res = $service->verify('token-generated-with-old-secret');

        $this->assertTrue($res['success']);
        $this->assertSame('previous', $res['key_used']);
    }

    #[Test]
    public function superadmin_can_run_diagnostic_tests(): void
    {
        Setting::set('turnstile.secret_key', 'test_secret', 'security');

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $superadmin = $this->superAdmin();

        $response = $this->actingAs($superadmin)
            ->postJson(route('admin.sistem.bot-protection.test'), [
                'test_target' => 'primary',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('type', 'api_ping');
    }

    #[Test]
    public function login_enforces_turnstile_in_production_mode(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'production', 'security');
        Setting::set('turnstile.secret_key', 'test_secret', 'security');
        Setting::set('turnstile.site_key', 'test_site', 'security');

        $response = $this->post(route('login.store'), [
            'username' => 'testuser',
            'password' => 'secret123',
            'cf-turnstile-response' => '',
        ]);

        $response->assertSessionHasErrors(['turnstile']);
    }

    #[Test]
    public function register_enforces_turnstile_in_production_mode(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'production', 'security');
        Setting::set('turnstile.secret_key', 'test_secret', 'security');
        Setting::set('turnstile.site_key', 'test_site', 'security');

        $response = $this->post(route('register.store'), [
            'nama_lengkap' => 'Test User',
            'username' => 'newuser',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agree_terms' => '1',
            'cf-turnstile-response' => '',
        ]);

        $response->assertSessionHasErrors(['turnstile']);
    }

    #[Test]
    public function register_otp_verification_enforces_turnstile_in_production_mode(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'production', 'security');
        Setting::set('turnstile.secret_key', 'test_secret', 'security');
        Setting::set('turnstile.site_key', 'test_site', 'security');

        $response = $this->withSession(['register_email' => 'pending@example.com'])
            ->post(route('register.otp.verify'), [
                'otp' => '123456',
                'cf-turnstile-response' => '',
            ]);

        $response->assertSessionHasErrors(['turnstile']);
    }

    #[Test]
    public function forgot_password_otp_request_enforces_turnstile_in_production_mode(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'production', 'security');
        Setting::set('turnstile.secret_key', 'test_secret', 'security');
        Setting::set('turnstile.site_key', 'test_site', 'security');

        $user = User::factory()->create();

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
            'cf-turnstile-response' => '',
        ]);

        $response->assertSessionHasErrors(['turnstile']);
    }

    #[Test]
    public function forgot_password_otp_verification_enforces_turnstile_in_production_mode(): void
    {
        Setting::set('turnstile.enabled', true, 'security');
        Setting::set('turnstile.mode', 'production', 'security');
        Setting::set('turnstile.secret_key', 'test_secret', 'security');
        Setting::set('turnstile.site_key', 'test_site', 'security');

        $response = $this->withSession(['reset_password_email' => 'user@example.com'])
            ->post(route('password.otp.verify'), [
                'otp' => '123456',
                'cf-turnstile-response' => '',
            ]);

        $response->assertSessionHasErrors(['turnstile']);
    }
}
