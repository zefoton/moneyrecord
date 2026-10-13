<?php

namespace Tests\Feature;

use App\Jobs\SendCampaignJob;
use App\Models\AdminAuditLog;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\EmailLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Modul 7 (Bagian 3) — Email & Campaign.
 *
 * The transport is always SMTP, so a deterministic "transport unavailable"
 * test just points host/port at a closed local port: connection refused is
 * immediate, no network and no flakiness.
 */
class EmailModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    private function superadmin(): User
    {
        return User::factory()->create(['role' => UserRole::SuperAdmin]);
    }

    private function configureClosedTransport(): void
    {
        Setting::set('mail.provider', 'smtp', 'mail');
        Setting::set('mail.host', '127.0.0.1', 'mail');
        Setting::set('mail.port', 1, 'mail');
        Setting::set('mail.encryption', 'none', 'mail');
        Setting::set('mail.from_name', 'Money Record', 'mail');
        Setting::set('mail.from_address', 'noreply@test.local', 'mail');
    }

    // --------------------------------------------------------- provider config

    public function test_admin_can_save_provider_config_and_keep_the_password_secret(): void
    {
        $this->actingAs($this->admin);

        $response = $this->put('/admin/email/config', [
            'mail_provider'     => 'brevo',
            'mail_host'         => 'smtp-relay.brevo.com',
            'mail_port'         => 587,
            'mail_encryption'   => 'tls',
            'mail_username'     => 'user@test.local',
            'mail_password'     => 'sekret',
            'mail_from_name'    => 'Money Record',
            'mail_from_address' => 'noreply@moneyrecord.app',
        ], ['HTTP_REFERER' => '/admin/email']);

        $response->assertRedirect('/admin/email');
        $response->assertSessionHas('success');

        $this->assertSame('brevo', Setting::get('mail.provider'));
        $this->assertSame('smtp-relay.brevo.com', Setting::get('mail.host'));
        $this->assertSame(587, Setting::get('mail.port'));

        // The password row is a secret and stays in the DB — but never echoes.
        $row = Setting::query()->where('key', 'mail.password')->firstOrFail();
        $this->assertTrue($row->is_secret);
        $this->assertSame('sekret', $row->value);

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'email.config_updated']);

        // Editing without retyping the password keeps the old secret.
        $this->put('/admin/email/config', [
            'mail_provider'     => 'postmark',
            'mail_host'         => 'smtp.postmarkapp.com',
            'mail_port'         => 587,
            'mail_encryption'   => 'tls',
            'mail_username'     => '',
            'mail_password'     => '',
            'mail_from_name'    => 'Money Record',
            'mail_from_address' => 'noreply@moneyrecord.app',
        ], ['HTTP_REFERER' => '/admin/email'])->assertRedirect('/admin/email');

        $this->assertSame('postmark', Setting::get('mail.provider'));
        $this->assertSame('sekret', Setting::query()->where('key', 'mail.password')->firstOrFail()->value);
    }

    public function test_guests_and_regular_users_cannot_reach_the_admin_email_panel(): void
    {
        $guest = $this->get('/admin/email');
        $guest->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => UserRole::User]));
        $this->get('/admin/email')->assertNotFound();
    }

    // ------------------------------------------------------------------ sends

    public function test_test_send_is_logged_as_failed_when_the_transport_is_unreachable(): void
    {
        $this->configureClosedTransport();

        $this->actingAs($this->admin)
            ->post('/admin/email/test', ['to' => 'someone@example.com'], ['HTTP_REFERER' => '/admin/email'])
            ->assertRedirect('/admin/email')
            ->assertSessionHas('error');

        $log = EmailLog::query()->orderByDesc('created_at')->firstOrFail();
        $this->assertSame('someone@example.com', $log->recipient);
        $this->assertSame(EmailLog::STATUS_FAILED, $log->status);
        $this->assertNotEmpty($log->error);

        $this->assertDatabaseHas('security_logs', ['event' => 'email.test_sent']);
    }

    public function test_test_send_without_configuration_fails_without_touching_network(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/email/test', ['to' => 'someone@example.com'], ['HTTP_REFERER' => '/admin/email'])
            ->assertRedirect('/admin/email')
            ->assertSessionHas('error');

        $log = EmailLog::query()->firstOrFail();
        $this->assertSame(EmailLog::STATUS_FAILED, $log->status);
        $this->assertStringContainsString('belum dikonfigurasi', (string) $log->error);
    }

    // --------------------------------------------------------------- campaigns

    public function test_campaign_store_snapshots_the_selected_segment(): void
    {
        Queue::fake();

        User::factory()->count(2)->create(['role' => UserRole::User]);
        User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($this->superadmin());

        $response = $this->post('/admin/email/campaigns', [
            'subject'       => 'Penting: pembaruan',
            'body'          => '**Halo**, ini pengumuman.',
            'segment'       => Campaign::SEGMENT_USERS,
            'schedule_type' => Campaign::SCHEDULE_NOW,
            'scheduled_at'  => null,
        ], ['HTTP_REFERER' => '/admin/email/campaigns']);

        $campaign = Campaign::query()->firstOrFail();
        $response->assertRedirect(route('admin.email.campaigns.show', $campaign));
        $this->assertSame(Campaign::STATUS_QUEUED, $campaign->status);
        $this->assertSame(Campaign::SEGMENT_USERS, $campaign->segment);
        $this->assertSame(2, (int) $campaign->total_recipients);
        $this->assertSame(2, $campaign->recipients()->count());
        $this->assertSame('Penting: pembaruan', $campaign->subject);

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'email.campaign_created']);
    }

    public function test_immediate_campaign_dispatches_a_send_job(): void
    {
        Queue::fake();

        User::factory()->count(2)->create(['role' => UserRole::User]);

        $this->actingAs($this->superadmin())
            ->post('/admin/email/campaigns', [
                'subject'       => 'Segera dikirim',
                'body'          => 'Isi email.',
                'segment'       => Campaign::SEGMENT_USERS,
                'schedule_type' => Campaign::SCHEDULE_NOW,
                'scheduled_at'  => null,
            ]);

        $campaign = Campaign::query()->firstOrFail();

        Queue::assertPushed(SendCampaignJob::class, fn (SendCampaignJob $job) => $job->campaignId === $campaign->id);
    }

    public function test_a_scheduled_campaign_is_not_dispatched_before_its_time(): void
    {
        Queue::fake();

        $campaign = Campaign::create([
            'created_by'      => $this->admin->id,
            'subject'         => 'Nanti',
            'body'            => 'Isi.',
            'segment'         => Campaign::SEGMENT_ALL,
            'schedule_type'   => Campaign::SCHEDULE_LATER,
            'status'          => Campaign::STATUS_QUEUED,
            'scheduled_at'    => now()->addHour(),
            'total_recipients' => 1,
        ]);

        Artisan::call('campaigns:dispatch');

        Queue::assertNothingPushed();

        // Make it due (scheduler ticks every minute) — now it goes.
        $campaign->update(['scheduled_at' => now()->subMinute()]);

        Artisan::call('campaigns:dispatch');

        Queue::assertPushed(SendCampaignJob::class, fn (SendCampaignJob $job) => $job->campaignId === $campaign->id);
    }

    public function test_every_recipient_send_fails_campaign_marks_it_failed_and_counts(): void
    {
        $this->configureClosedTransport();

        User::factory()->count(2)->create(['role' => UserRole::User]);

        $this->actingAs($this->superadmin())
            ->post('/admin/email/campaigns', [
                'subject'       => 'Gagal semua',
                'body'          => 'Isi.',
                'segment'       => Campaign::SEGMENT_USERS,
                'schedule_type' => Campaign::SCHEDULE_NOW,
                'scheduled_at'  => null,
            ]);

        $campaign = Campaign::query()->firstOrFail();

        // The sync driver ran the SendCampaignJob chain inline: each recipient
        // hit the closed port and recorded a failed EmailLog.
        $this->assertSame(Campaign::STATUS_FAILED, $campaign->fresh()->status);
        $this->assertSame(2, (int) $campaign->fresh()->failed_count);
        $this->assertSame(0, (int) $campaign->fresh()->sent_count);
        $this->assertSame(2, $campaign->recipients()->where('status', CampaignRecipient::STATUS_FAILED)->count());
        $this->assertSame(2, EmailLog::query()->where('status', EmailLog::STATUS_FAILED)->count());
        $this->assertNotNull($campaign->fresh()->sent_at);
    }

    public function test_cancelling_a_queued_campaign_guards_against_further_sends(): void
    {
        $this->configureClosedTransport();

        $campaign = Campaign::create([
            'created_by'      => $this->admin->id,
            'subject'         => 'Jangan kirim',
            'body'            => 'Isi.',
            'segment'         => Campaign::SEGMENT_ALL,
            'schedule_type'   => Campaign::SCHEDULE_NOW,
            'status'          => Campaign::STATUS_QUEUED,
            'scheduled_at'    => null,
            'total_recipients' => 1,
        ]);
        CampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id'     => $this->admin->id,
            'email'       => $this->admin->email,
        ]);

        $this->actingAs($this->superadmin())
            ->post('/admin/email/campaigns/'.$campaign->id.'/batal', ['HTTP_REFERER' => '/admin/email/campaigns'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh = $campaign->fresh();
        $this->assertSame(Campaign::STATUS_CANCELLED, $fresh->status);

        // A cancelled campaign stays out of every future dispatch tick.
        Queue::fake();
        Artisan::call('campaigns:dispatch');
        Queue::assertNothingPushed();

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'email.campaign_cancelled']);
    }

    public function test_campaign_view_requires_an_admin_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::User]));
        $this->get('/admin/email/campaigns')->assertNotFound();
    }
}