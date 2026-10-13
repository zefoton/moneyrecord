<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\SecurityLog;
use App\Models\Setting;
use App\Models\SystemBackupLog;
use App\Models\User;
use App\Models\UserRole;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Modul 6 — System & Developer Tools.
 *
 * Everything under /admin/sistem is superadmin-only: log files and queue
 * payloads leak too much context (customer identifiers, stack traces, env
 * details) for a staff admin to scroll through them.
 */
class SystemToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => UserRole::SuperAdmin]);
    }

    protected function tearDown(): void
    {
        // A leftover maintenance `down` file would 503 every later test.
        if (file_exists(storage_path('framework/down'))) {
            Artisan::call('up');
        }

        foreach (glob(storage_path('logs/laravel-'.$this->name().'-*.log')) ?: [] as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    private function regular(): User
    {
        return User::factory()->create(['role' => UserRole::User]);
    }

    private function postRef(User $user, string $route, array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user)->post(
            route($route, $data),
            [],
            ['HTTP_REFERER' => route('admin.sistem.index')],
        );
    }

    #[Test]
    public function modul_6_is_superadmin_only(): void
    {
        $this->get('/admin/sistem')->assertRedirect(route('login'));

        $this->actingAs($this->regular())->get('/admin/sistem')->assertNotFound();
        $this->actingAs($this->regular())->get('/admin/sistem/log')->assertNotFound();
        $this->actingAs($this->regular())->get('/admin/sistem/antrean')->assertNotFound();

        $this->actingAs($this->admin())->get('/admin/sistem')->assertNotFound();
        $this->actingAs($this->admin())->get('/admin/sistem/log')->assertNotFound();
        $this->actingAs($this->admin())->get('/admin/sistem/antrean')->assertNotFound();

        $this->withoutExceptionHandling();
        $this->actingAs($this->owner);

        $this->get('/admin/sistem')->assertOk();
        $this->get('/admin/sistem/log')->assertOk();
        $this->get('/admin/sistem/antrean')->assertOk();
    }

    #[Test]
    public function modul_6_actions_are_superadmin_only(): void
    {
        foreach ([
            ['put', 'admin.sistem.backup.config'],
            ['post', 'admin.sistem.backup.run'],
            ['post', 'admin.sistem.cache.clear'],
            ['post', 'admin.sistem.maintenance'],
        ] as [$verb, $route]) {
            $this->actingAs($this->admin())->{$verb}(route($route))->assertNotFound();
        }
    }

    #[Test]
    public function tools_page_shows_backup_storage_and_maintenance_state(): void
    {
        Setting::set('backup.last_status', 'success', 'backup');
        Setting::set('backup.last_file', 'moneyrecord_20261009_010203.sql.gz', 'backup');
        Setting::set('backup_s3_bucket', 'mr-prod-backups', 'backup');

        $this->withoutExceptionHandling();
        $this->actingAs($this->owner)
            ->get('/admin/sistem')
            ->assertOk()
            ->assertSee('Backup Database')
            ->assertSee('Backup Sekarang')
            ->assertSee('Penyimpanan S3-compatible')
            ->assertSee('Mode Pemeliharaan')
            ->assertSee('moneyrecord_20261009_010203.sql.gz');
    }

    // ------------------------------------------------------------ Backup

    #[Test]
    public function backup_configuration_is_persisted_and_audited(): void
    {
        $this->withoutExceptionHandling();

        $this->actingAs($this->owner)
            ->put(route('admin.sistem.backup.config'), [
                'backup_enabled'   => '1',
                'backup_hour'      => '2',
                'backup_retention' => '14',
                'backup_s3_enabled'   => '1',
                'backup_s3_endpoint'  => 'https://example.com',
                'backup_s3_region'    => 'auto',
                'backup_s3_bucket'    => 'mr-prod-backups',
                'backup_s3_prefix'    => 'moneyrecord/daily',
                'backup_s3_key'       => 'AKIA123',
                'backup_s3_secret'    => 'top-secret-value',
            ], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('success');

        $this->assertTrue((bool) Setting::get('backup.enabled'));
        $this->assertSame(2, (int) Setting::get('backup.hour'));
        $this->assertSame(14, (int) Setting::get('backup.retention'));
        $this->assertSame('mr-prod-backups', Setting::get('backup.s3_bucket'));

        $this->assertTrue(AdminAuditLog::where('action', 'system.backup.config')->exists());
        $this->assertTrue(SecurityLog::where('event', 'system.backup.config')->exists());
    }

    #[Test]
    public function s3_secret_is_marked_secret_and_never_echoed_back(): void
    {
        $this->withoutExceptionHandling();

        $this->actingAs($this->owner)
            ->put(route('admin.sistem.backup.config'), [
                'backup_hour'      => '3',
                'backup_retention' => '7',
                'backup_s3_enabled' => '1',
                'backup_s3_bucket'  => 'mr-prod-backups',
                'backup_s3_secret'  => 'super-secret',
            ], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'));

        // group() masks secret values — the panel can never print it back.
        $this->assertTrue(Setting::group('backup')['backup.s3_secret']['secret']);

        // An empty secret field keeps the stored value, it does not blank it.
        $this->actingAs($this->owner)
            ->put(route('admin.sistem.backup.config'), [
                'backup_hour'      => '3',
                'backup_retention' => '7',
                'backup_s3_enabled' => '1',
                'backup_s3_bucket'  => 'mr-prod-backups',
                'backup_s3_secret'  => '',
            ], ['HTTP_REFERER' => route('admin.sistem.index')]);

        $row = Setting::where('key', 'backup.s3_secret')->first();
        $this->assertSame('super-secret', $row->value);
    }

    #[Test]
    public function manual_backup_runs_the_pipeline_and_records_everything(): void
    {
        $this->withoutExceptionHandling();
        $this->partialMock(BackupService::class, function ($mock) {
            $mock->shouldReceive('createDump')->once()->andReturn('moneyrecord_manual.sql.gz');
            $mock->shouldReceive('s3Config')->once()->andReturn(['enabled' => false, 'config' => []]);
            $mock->shouldReceive('pruneLocal')->once()->andReturn(2);
        });

        $this->actingAs($this->owner)
            ->post(route('admin.sistem.backup.run'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('success');

        $this->assertSame('success', Setting::get('backup.last_status'));
        $this->assertSame('moneyrecord_manual.sql.gz', Setting::get('backup.last_file'));

        $this->assertTrue(SystemBackupLog::where('file_name', 'moneyrecord_manual.sql.gz')
            ->where('location', 'local')->where('status', 'success')->exists());

        $this->assertTrue(AdminAuditLog::where('action', 'system.backup.run')->exists());
        $this->assertTrue(SecurityLog::where('event', 'system.backup.run')->exists());
    }

    #[Test]
    public function failed_dump_records_a_failed_row_but_keeps_the_panel_working(): void
    {
        $this->partialMock(BackupService::class, function ($mock) {
            $mock->shouldReceive('createDump')->once()->andThrow(
                new \RuntimeException('mysqldump tidak ditemukan di container.')
            );
        });

        $this->actingAs($this->owner)
            ->post(route('admin.sistem.backup.run'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('error');

        $this->assertSame('failed', Setting::get('backup.last_status'));
        $this->assertTrue(SystemBackupLog::where('status', 'failed')->where('location', 'local')->exists());
    }

    #[Test]
    public function backup_delete_removes_the_file_and_is_audited(): void
    {
        $target = base_path('backups/moneyrecord_test_20261009.sql.gz');

        if (! is_dir(base_path('backups'))) {
            mkdir(base_path('backups'), 0775, true);
        }

        file_put_contents($target, 'fake dump');

        try {
            $this->withoutExceptionHandling();
            $this->actingAs($this->owner)
                ->delete(route('admin.sistem.backup.destroy', 'moneyrecord_test_20261009.sql.gz'),
                    [],
                    ['HTTP_REFERER' => route('admin.sistem.index')])
                ->assertRedirect(route('admin.sistem.index'))
                ->assertSessionHas('success');

            $this->assertFileDoesNotExist($target);
            $this->assertTrue(AdminAuditLog::where('action', 'system.backup.delete')->exists());
        } finally {
            @unlink($target);
        }
    }

    #[Test]
    public function backup_delete_rejects_path_traversal(): void
    {
        $this->actingAs($this->owner)
            ->delete(route('admin.sistem.backup.destroy', '../.env'), [], [
                'HTTP_REFERER' => route('admin.sistem.index'),
            ])->assertNotFound();
    }

    #[Test]
    public function backup_download_serves_file_and_is_audited(): void
    {
        $target = base_path('backups/moneyrecord_dl_test.sql.gz');
        if (! is_dir(base_path('backups'))) {
            mkdir(base_path('backups'), 0775, true);
        }
        file_put_contents($target, 'fake compressed content');

        try {
            $response = $this->actingAs($this->owner)
                ->get(route('admin.sistem.backup.download', 'moneyrecord_dl_test.sql.gz'));

            $response->assertOk();
            $response->assertHeader('content-disposition', 'attachment; filename=moneyrecord_dl_test.sql.gz');

            $this->assertTrue(AdminAuditLog::where('action', 'system.backup.download')->exists());
            $this->assertTrue(SecurityLog::where('event', 'system.backup.download')->exists());
        } finally {
            @unlink($target);
        }
    }

    #[Test]
    public function backup_download_rejects_path_traversal(): void
    {
        $this->actingAs($this->owner)
            ->get(route('admin.sistem.backup.download', '../.env'))
            ->assertNotFound();
    }

    #[Test]
    public function backup_restore_repopulates_database_and_is_audited(): void
    {
        $target = base_path('backups/moneyrecord_rst_test.sql.gz');
        if (! is_dir(base_path('backups'))) {
            mkdir(base_path('backups'), 0775, true);
        }
        file_put_contents($target, 'fake compressed content');

        $this->partialMock(BackupService::class, function ($mock) {
            $mock->shouldReceive('restore')->once()->with('moneyrecord_rst_test.sql.gz');
        });

        try {
            $this->actingAs($this->owner)
                ->post(route('admin.sistem.backup.restore', 'moneyrecord_rst_test.sql.gz'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
                ->assertRedirect(route('admin.sistem.index'))
                ->assertSessionHas('success');

            $this->assertTrue(AdminAuditLog::where('action', 'system.backup.restore')->exists());
            $this->assertTrue(SecurityLog::where('event', 'system.backup.restore')->exists());
        } finally {
            @unlink($target);
        }
    }

    #[Test]
    public function backup_restore_rejects_path_traversal(): void
    {
        $this->actingAs($this->owner)
            ->post(route('admin.sistem.backup.restore', '../.env'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertNotFound();
    }

    #[Test]
    public function backup_upload_restore_accepts_valid_file_and_is_audited(): void
    {
        $this->partialMock(BackupService::class, function ($mock) {
            $mock->shouldReceive('restoreFromPath')->once();
        });

        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('custom_backup.sql.gz', 50, 'application/gzip');

        $this->actingAs($this->owner)
            ->post(route('admin.sistem.backup.upload_restore'), ['backup_file' => $fakeFile], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('success');

        $this->assertTrue(AdminAuditLog::where('action', 'system.backup.upload_restore')->exists());
        $this->assertTrue(SecurityLog::where('event', 'system.backup.upload_restore')->exists());
    }

    #[Test]
    public function backup_upload_restore_rejects_invalid_extension(): void
    {
        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('malicious.php', 10, 'text/x-php');

        $this->actingAs($this->owner)
            ->post(route('admin.sistem.backup.upload_restore'), ['backup_file' => $fakeFile], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('error');
    }

    // -------------------------------------------------------------- Cache

    #[Test]
    public function clearing_cache_is_audited(): void
    {
        $this->withoutExceptionHandling();

        $this->actingAs($this->owner)
            ->post(route('admin.sistem.cache.clear'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('success');

        $this->assertTrue(AdminAuditLog::where('action', 'system.cache_cleared')->exists());
        $this->assertTrue(SecurityLog::where('event', 'system.cache_cleared')->exists());
    }

    // --------------------------------------------------------- Maintenance

    #[Test]
    public function maintenance_mode_locks_everyone_but_gives_the_owner_a_bypass(): void
    {
        $this->actingAs($this->owner)
            ->post(route('admin.sistem.maintenance'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('success', function (string $message) {
                // The secret one-shot URL is part of the flash.
                return str_contains($message, 'Mode pemeliharaan AKTIF') && str_contains($message, url('/'));
            });

        $this->assertTrue(app()->isDownForMaintenance());
        $this->assertTrue(AdminAuditLog::where('action', 'system.maintenance.enabled')->exists());
        $this->assertTrue(SecurityLog::where('event', 'maintenance.enabled')->exists());

        // Guests and staff see the 503 page.
        $this->get('/')->assertStatus(503);
        $this->actingAs($this->admin())->get('/admin')->assertStatus(503);

        // A staff admin must never reach the toggle while down.
        $this->actingAs($this->admin())
            ->post(route('admin.sistem.maintenance'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertStatus(503);

        // The owner opens the one-shot bypass URL printed in the flash message.
        // (The HTTP test client does not persist response cookies between
        // calls, so the cookie must be forwarded explicitly.)
        preg_match('!https?://[^\s]+!', (string) session('success'), $match);
        $secretKey = ltrim((string) parse_url($match[0], PHP_URL_PATH), '/');

        $bypass = \Illuminate\Foundation\Http\MaintenanceModeBypassCookie::create($secretKey)->getValue();
        $this->get('/')->assertStatus(503); // still locked without the cookie
        $this->withUnencryptedCookies(['laravel_maintenance' => $bypass])->get('/')->assertOk();

        // Back inside, the owner can switch maintenance back off.
        $this->actingAs($this->owner)
            ->withUnencryptedCookies(['laravel_maintenance' => $bypass])
            ->post(route('admin.sistem.maintenance'), [], ['HTTP_REFERER' => route('admin.sistem.index')])
            ->assertRedirect(route('admin.sistem.index'))
            ->assertSessionHas('success');

        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertTrue(AdminAuditLog::where('action', 'system.maintenance.disabled')->exists());
    }

    #[Test]
    public function maintenance_down_accepts_the_secret_path_once(): void
    {
        $secret = 'rahasia-bypass';

        Artisan::call('down', ['--secret' => $secret]);

        $this->get('/')->assertStatus(503);
        $this->get('/'.$secret)->assertRedirect('/');

        $bypass = \Illuminate\Foundation\Http\MaintenanceModeBypassCookie::create($secret)->getValue();
        $this->withUnencryptedCookies(['laravel_maintenance' => $bypass])->get('/')->assertOk();

        Artisan::call('up');
    }

    // -------------------------------------------------------------- Queue

    #[Test]
    public function queue_retry_all_and_purge_are_audited(): void
    {
        $this->withoutExceptionHandling();

        $this->actingAs($this->owner)
            ->post(route('admin.sistem.queue.retry'), [], ['HTTP_REFERER' => route('admin.sistem.queue')])
            ->assertRedirect(route('admin.sistem.queue'));
        $this->assertTrue(AdminAuditLog::where('action', 'system.queue.retry_all')->exists());

        $this->actingAs($this->owner)
            ->delete(route('admin.sistem.queue.purge'), [], ['HTTP_REFERER' => route('admin.sistem.queue')])
            ->assertRedirect(route('admin.sistem.queue'));
        $this->assertTrue(AdminAuditLog::where('action', 'system.queue.purge')->exists());
        $this->assertTrue(SecurityLog::where('event', 'system.queue.failed.purge')->exists());
    }

    // ---------------------------------------------------------------- Logs

    #[Test]
    public function log_page_lists_and_shows_a_file(): void
    {
        $name = 'laravel-'.$this->name().'-'.strtolower(str()->random(6)).'.log';
        $path = storage_path('logs/'.$name);
        file_put_contents($path, "local.INFO: sesuatu terjadi\n");

        try {
            $this->withoutExceptionHandling();
            $this->actingAs($this->owner)->get('/admin/sistem/log')->assertOk()->assertSee($name, false);

            $this->actingAs($this->owner)
                ->get(route('admin.sistem.logs.view', $name))
                ->assertOk()
                ->assertSee('sesuatu terjadi', false);
        } finally {
            @unlink($path);
        }
    }

    #[Test]
    public function log_delete_removes_the_file_and_is_audited(): void
    {
        $name = 'laravel-'.$this->name().'-'.strtolower(str()->random(6)).'.log';
        $path = storage_path('logs/'.$name);
        file_put_contents($path, 'content');

        try {
            $this->withoutExceptionHandling();
            $this->actingAs($this->owner)
                ->delete(route('admin.sistem.logs.destroy', $name), [], ['HTTP_REFERER' => route('admin.sistem.logs')])
                ->assertRedirect(route('admin.sistem.logs'))
                ->assertSessionHas('success');

            $this->assertFileDoesNotExist($path);
            $this->assertTrue(AdminAuditLog::where('action', 'system.log_deleted')->exists());
        } finally {
            @unlink($path);
        }
    }

    #[Test]
    public function log_view_rejects_files_outside_the_laravel_glob(): void
    {
        $this->actingAs($this->owner)->get(route('admin.sistem.logs.view', '..%2F.env'))->assertNotFound();

        $this->actingAs($this->owner)->get(route('admin.sistem.logs.view', 'nonexistent.log'))->assertNotFound();
    }
}