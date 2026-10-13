<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\SecurityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The security and audit trail: one row per auth event, one row per admin
 * action, both append-only and both kept for a bounded time.
 *
 * Why it exists: the brief requires being able to answer "who changed this
 * setting and when" and "why can't this person get in" without shell access.
 * Those answers only hold if BOTH directions are recorded — a log that keeps
 * only successes is useless for the second question — and if secrets can never
 * reach the table, because the log is readable by staff and an audit row is
 * only as safe as the data written into it.
 */
class SecurityLoggingTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    #[Test]
    public function a_successful_login_is_recorded_with_the_actor(): void
    {
        $user = $this->user();

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $log = SecurityLog::latest('created_at')->first();

        $this->assertNotNull($log);
        $this->assertSame(SecurityLog::LOGIN_SUCCEEDED, $log->event);
        $this->assertSame('success', $log->outcome);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($user->username, $log->user_name);
        $this->assertSame($user->roleEnum()->value, $log->actor_role);
    }

    #[Test]
    public function a_wrong_password_is_recorded_as_a_failure(): void
    {
        $user = $this->user();

        $this->from(route('login'))
            ->post(route('login'), [
                'username' => $user->username,
                'password' => 'bukan-password-yang-benar',
            ])
            ->assertSessionHasErrors('username');

        $log = SecurityLog::latest('created_at')->first();

        $this->assertNotNull($log, 'A failed attempt must still leave a row.');
        $this->assertSame(SecurityLog::LOGIN_FAILED, $log->event);
        $this->assertSame('failed', $log->outcome);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($user->username, $log->user_name);

        // The attempted identity is stored; the password never is.
        $this->assertSame($user->username, $log->meta['attempted'] ?? null);
        $this->assertStringNotContainsString('bukan-password', json_encode($log->meta ?? []));
    }

    #[Test]
    public function an_unknown_username_still_leaves_a_failure_row(): void
    {
        $this->from(route('login'))
            ->post(route('login'), [
                'username' => 'penyusup-tidak-ada',
                'password' => 'tebakan',
            ])
            ->assertSessionHasErrors('username');

        $log = SecurityLog::latest('created_at')->first();

        $this->assertNotNull($log);
        $this->assertSame(SecurityLog::LOGIN_FAILED, $log->event);
        $this->assertSame('failed', $log->outcome);
        $this->assertNull($log->user_id, 'The account does not exist, so no user_id.');
        $this->assertSame('penyusup-tidak-ada', $log->user_name);
    }

    #[Test]
    public function logout_is_recorded_against_the_account_that_left(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->post(route('logout'))->assertRedirect(route('landing'));

        $this->assertGuest();

        $log = SecurityLog::latest('created_at')->first();

        $this->assertNotNull($log);
        $this->assertSame(SecurityLog::LOGOUT, $log->event);
        $this->assertSame($user->id, $log->user_id);
        // The session is already invalidated by the time the row is written,
        // so this also proves logging survives a torn-down session.
        $this->assertSame($user->username, $log->user_name);
    }

    /**
     * An account still owing the wizard must be able to sign out too —
     * otherwise a half-finished setup locks you in, which is exactly why
     * `logout` is listed as always-allowed in RequireOnboarding.
     */
    #[Test]
    public function an_unfinished_account_can_still_log_out(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => null]);
        $this->actingAs($user);

        $this->post(route('logout'))->assertRedirect(route('landing'));

        $this->assertGuest();
        $this->assertSame(SecurityLog::LOGOUT, SecurityLog::latest('created_at')->first()->event);
    }

    /**
     * The inverse guard: hitting the wizard while fully onboarded sends you
     * back to the dashboard rather than into setup.
     */
    #[Test]
    public function an_onboarded_account_is_redirected_off_the_wizard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('setup.index'))->assertRedirect(route('dashboard'));
    }

    #[Test]
    public function every_auth_event_the_panel_filters_on_can_be_recorded(): void
    {
        $user = $this->user();

        foreach (SecurityLog::events() as $event) {
            SecurityLog::create([
                'event' => $event,
                'user_id' => $user->id,
                'user_name' => $user->username,
                'actor_role' => $user->roleEnum()->value,
                'outcome' => 'success',
                'created_at' => now(),
            ]);
        }

        $this->assertCount(count(SecurityLog::events()), SecurityLog::all());
        $this->assertContains(SecurityLog::IMPERSONATED, SecurityLog::events());
        $this->assertContains(SecurityLog::SESSION_FORCED, SecurityLog::events());
    }

    #[Test]
    public function an_audit_row_never_stores_a_secret(): void
    {
        $actor = $this->user();

        $clean = AdminAuditLog::redact([
            'password' => 'rahasia-123',
            'name' => 'Saweria',
            'api_key' => 'sk-live-abc',
            'nested' => ['client_secret' => 'xyz', 'label' => 'aman'],
        ]);

        $this->assertSame('***', $clean['password']);
        $this->assertSame('Saweria', $clean['name']);
        $this->assertSame('***', $clean['api_key']);
        $this->assertSame('***', $clean['nested']['client_secret']);
        $this->assertSame('aman', $clean['nested']['label']);

        $admin = new \App\Services\AdminAudit;
        $admin->record($actor, 'settings.updated', null, ['password' => 'lama'], ['password' => 'baru'], 'Ubah password');

        $row = AdminAuditLog::latest('created_at')->first();

        $this->assertNotNull($row);
        $this->assertSame('***', $row->old_values['password']);
        $this->assertSame('***', $row->new_values['password']);
        $this->assertSame($actor->id, $row->actor_id);
        $this->assertSame($actor->roleEnum()->value, $row->actor_role);
    }

    #[Test]
    public function audit_diff_records_only_the_keys_that_changed(): void
    {
        $old = ['a' => '1', 'b' => '2'];
        $new = ['a' => '1', 'b' => '3', 'c' => '4'];

        [$changedOld, $changedNew] = \App\Services\AdminAudit::diff($old, $new);

        $this->assertSame(['b' => '2'], $changedOld);
        $this->assertSame(['b' => '3', 'c' => '4'], $changedNew);
        $this->assertArrayNotHasKey('a', $changedOld, 'An unchanged key must not create noise.');
    }

    #[Test]
    public function retention_purges_old_rows_and_keeps_recent_ones(): void
    {
        Setting::set('security.log_retention_days', 30, 'security');

        SecurityLog::create([
            'event' => SecurityLog::LOGIN_SUCCEEDED,
            'user_name' => 'lama',
            'outcome' => 'success',
            'created_at' => now()->subDays(60),
        ]);
        SecurityLog::create([
            'event' => SecurityLog::LOGIN_SUCCEEDED,
            'user_name' => 'baru',
            'outcome' => 'success',
            'created_at' => now()->subDay(),
        ]);

        $removed = SecurityLog::purge();

        $this->assertSame(1, $removed);
        $this->assertSame(1, SecurityLog::count());
        $this->assertSame('baru', SecurityLog::sole()->user_name);
    }

    #[Test]
    public function a_zero_retention_setting_keeps_everything(): void
    {
        Setting::set('security.log_retention_days', 0, 'security');

        SecurityLog::create([
            'event' => SecurityLog::LOGIN_SUCCEEDED,
            'user_name' => 'lama',
            'outcome' => 'success',
            'created_at' => now()->subYears(5),
        ]);

        $this->assertSame(0, SecurityLog::purge());
        $this->assertSame(1, SecurityLog::count());
    }

    #[Test]
    public function writing_a_log_never_breaks_the_request_it_documents(): void
    {
        // A model whose table was dropped mid-flight is the realistic failure
        // mode; the login must still succeed rather than 500.
        $user = $this->user();

        \Illuminate\Support\Facades\DB::statement('DROP TABLE security_logs');

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}