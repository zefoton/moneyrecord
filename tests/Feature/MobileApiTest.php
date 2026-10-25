<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'role' => 'user',
            'onboarding_completed_at' => now(),
        ]);
        $this->token = app(JwtService::class)->generateToken($this->user, 30);
    }

    private function authHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->token,
            'Accept'        => 'application/json',
            'X-App-Version' => '1.3.0',
        ];
    }

    #[Test]
    public function it_can_crud_assets(): void
    {
        // 1. Create
        $response = $this->withHeaders($this->authHeaders())
            ->postJson(route('api.mobile.assets.store'), [
                'name'    => 'Tabungan BCA',
                'type'    => 'bank',
                'balance' => 250000,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Tabungan BCA');

        $assetId = $response->json('data.id');

        // 2. Update
        $updateRes = $this->withHeaders($this->authHeaders())
            ->putJson(route('api.mobile.assets.update', $assetId), [
                'name'    => 'BCA Tabungan Utama',
                'type'    => 'bank',
                'balance' => 0, // Nolkan saldo agar bisa dihapus
            ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('data.name', 'BCA Tabungan Utama');

        // 3. Delete
        $deleteRes = $this->withHeaders($this->authHeaders())
            ->deleteJson(route('api.mobile.assets.destroy', $assetId));

        $deleteRes->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('assets', ['id' => $assetId]);
    }

    #[Test]
    public function it_can_crud_categories(): void
    {
        // 1. Create
        $response = $this->withHeaders($this->authHeaders())
            ->postJson(route('api.mobile.categories.store'), [
                'name' => 'Transport Harian',
                'type' => 'expense',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Transport Harian');

        $catId = $response->json('data.id');

        // 2. Update
        $updateRes = $this->withHeaders($this->authHeaders())
            ->putJson(route('api.mobile.categories.update', $catId), [
                'name' => 'Bensin & Transportasi',
                'type' => 'expense',
            ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('data.name', 'Bensin & Transportasi');

        // 3. Delete
        $deleteRes = $this->withHeaders($this->authHeaders())
            ->deleteJson(route('api.mobile.categories.destroy', $catId));

        $deleteRes->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('categories', ['id' => $catId]);
    }

    #[Test]
    public function it_can_crud_transactions_with_balance_adjustment(): void
    {
        $asset = Asset::create([
            'user_id' => $this->user->id,
            'name'    => 'Kas Utama',
            'type'    => 'cash',
            'balance' => 100000,
        ]);

        $category = Category::create([
            'user_id' => $this->user->id,
            'name'    => 'Makan',
            'type'    => 'expense',
        ]);

        // 1. Create transaction
        $createRes = $this->withHeaders($this->authHeaders())
            ->postJson(route('api.mobile.transactions.store'), [
                'type'        => 'expense',
                'amount'      => 30000,
                'asset_id'    => $asset->id,
                'category_id' => $category->id,
                'date'        => now()->toDateString(),
                'description' => 'Makan Bakso',
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $trxId = $createRes->json('data.id');
        // Saldo berkurang 30.000 -> sisa 70.000
        $this->assertEquals(70000, (int) $asset->fresh()->balance);

        // 2. Update transaction (ubah nominal ke 20.000)
        $updateRes = $this->withHeaders($this->authHeaders())
            ->putJson(route('api.mobile.transactions.update', $trxId), [
                'type'        => 'expense',
                'amount'      => 20000,
                'asset_id'    => $asset->id,
                'category_id' => $category->id,
                'date'        => now()->toDateString(),
                'description' => 'Makan Bakso Diskon',
            ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // Saldo disesuaikan: revert 30.000 lalu kurangi 20.000 -> saldo jadi 80.000
        $this->assertEquals(80000, (int) $asset->fresh()->balance);

        // 3. Delete transaction
        $delRes = $this->withHeaders($this->authHeaders())
            ->deleteJson(route('api.mobile.transactions.destroy', $trxId));

        $delRes->assertStatus(200);

        // Saldo kembali utuh ke 100.000
        $this->assertEquals(100000, (int) $asset->fresh()->balance);
        $this->assertDatabaseMissing('transactions', ['id' => $trxId]);
    }

    #[Test]
    public function it_allows_admin_to_view_and_update_mobile_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'onboarding_completed_at' => now(),
        ]);

        // 1. Non-admin ditolak dengan 404 (anti-enumeration agar tidak membocorkan panel admin)
        $this->actingAs($this->user)
            ->get(route('admin.mobile.index'))
            ->assertStatus(404);

        // 2. Admin dapat melihat halaman pengaturan mobile
        $this->actingAs($admin)
            ->get(route('admin.mobile.index'))
            ->assertStatus(200)
            ->assertSee('Pengaturan Aplikasi Mobile');

        // 3. Admin dapat memperbarui setting
        $updateResponse = $this->actingAs($admin)
            ->put(route('admin.mobile.update'), [
                'api_version'      => 'v1',
                'api_path'         => '/api/mobile-v1',
                'min_version'      => '1.3.0',
                'apk_version'      => '1.3.0',
                'apk_size'         => '24.5 MB',
                'force_update'     => '1',
                'update_message'   => 'Harap perbarui aplikasi Anda ke versi terbaru.',
                'enable_playstore' => '1',
                'playstore_url'    => 'https://play.google.com/store/apps/details?id=com.beznproject.moneyrecord.mobile',
            ]);

        $updateResponse->assertRedirect(route('admin.mobile.index'))
            ->assertSessionHas('status');

        $this->assertEquals('/api/mobile-v1', \App\Models\Setting::get('mobile.api_path'));
        $this->assertEquals('1.3.0', \App\Models\Setting::get('mobile.min_version'));
        $this->assertTrue((bool) \App\Models\Setting::get('mobile.force_update'));
        $this->assertTrue((bool) \App\Models\Setting::get('mobile.enable_playstore'));
        $this->assertEquals('https://play.google.com/store/apps/details?id=com.beznproject.moneyrecord.mobile', \App\Models\Setting::get('mobile.playstore_url'));
    }

    #[Test]
    public function it_allows_admin_to_upload_apk_file(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $admin = User::factory()->create([
            'role' => 'admin',
            'onboarding_completed_at' => now(),
        ]);

        $fakeApk = \Illuminate\Http\UploadedFile::fake()->create('moneyrecord-release.apk', 2048, 'application/vnd.android.package-archive');

        $response = $this->actingAs($admin)
            ->post(route('admin.mobile.upload-apk'), [
                'apk_file'        => $fakeApk,
                'release_version' => '1.3.0',
                'release_size'    => '2.0 MB',
            ]);

        $response->assertRedirect(route('admin.mobile.index'))
            ->assertSessionHas('status');

        $apkFilename = \App\Models\Setting::get('mobile.apk_filename');
        $apkPath = \App\Models\Setting::get('mobile.apk_path');

        $this->assertNotEmpty($apkFilename);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($apkPath);
    }

    #[Test]
    public function it_renders_public_download_page_and_streams_apk(): void
    {
        \App\Models\Setting::set('mobile.apk_version', '1.3.0', 'mobile');
        \App\Models\Setting::set('mobile.apk_size', '24.5 MB', 'mobile');
        \App\Models\Setting::set('mobile.apk_filename', 'moneyrecord-v1.3.0.apk', 'mobile');
        \App\Models\Setting::set('mobile.enable_playstore', false, 'mobile');

        // 1. Halaman publik download
        $pageResponse = $this->get(route('download'));
        $pageResponse->assertStatus(200)
            ->assertSee('Unduh Aplikasi Android')
            ->assertSee('1.3.0')
            ->assertDontSee('Google Play Store');

        // 2. Jika enable_playstore aktif, tombol Play Store muncul
        \App\Models\Setting::set('mobile.enable_playstore', true, 'mobile');
        \App\Models\Setting::set('mobile.playstore_url', 'https://play.google.com/store/apps/details?id=com.beznproject.moneyrecord.mobile', 'mobile');

        $pageResponseWithPlaystore = $this->get(route('download'));
        $pageResponseWithPlaystore->assertStatus(200)
            ->assertSee('Google Play Store');

        // 3. Unduh berkas APK
        $downloadResponse = $this->get(route('download.apk'));
        $downloadResponse->assertStatus(200);
        $this->assertStringContainsString('application/vnd.android.package-archive', $downloadResponse->headers->get('Content-Type') ?? '');
    }
    #[Test]
    public function it_can_fetch_notifications_and_mark_as_read(): void
    {
        $inviter = User::factory()->create();
        $book = \App\Models\SharedBook::create([
            'name'        => 'Proyek Test',
            'owner_id'    => $inviter->id,
            'description' => 'Buku Kas Bersama',
        ]);

        $invitation = \App\Models\SharedBookInvitation::create([
            'shared_book_id' => $book->id,
            'inviter_id'     => $inviter->id,
            'invitee_id'     => $this->user->id,
            'status'         => 'pending',
            'role'           => 'editor',
        ]);

        $announcement = \App\Models\Announcement::create([
            'title'        => 'Pengumuman Penting',
            'body'         => 'Sistem baru telah aktif.',
            'is_published' => true,
            'starts_at'    => now()->subMinute(),
        ]);

        // 1. Ambil notifikasi via mobile API
        $response = $this->getJson('/api/mobile/v1/notifications', $this->authHeaders());
        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('invitations_count', 1)
            ->assertJsonPath('announcements_count', 1);

        // 2. Tandai salah satu notifikasi sudah dibaca
        $readResponse = $this->postJson('/api/mobile/v1/notifications/read', [
            'notification_type' => 'invitation',
            'notification_id'   => $invitation->id,
        ], $this->authHeaders());

        $readResponse->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // 3. Cek kembali unread count
        $afterRead = $this->getJson('/api/mobile/v1/notifications', $this->authHeaders());
        $afterRead->assertStatus(200)
            ->assertJsonPath('unread_count', 1);
    }

    #[Test]
    public function it_can_mark_all_notifications_as_read(): void
    {
        $announcement = \App\Models\Announcement::create([
            'title'        => 'Pengumuman 1',
            'body'         => 'Isi pengumuman 1',
            'is_published' => true,
        ]);

        $response = $this->postJson('/api/mobile/v1/notifications/read-all', [], $this->authHeaders());
        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('unread_count', 0);

        $checkResponse = $this->getJson('/api/mobile/v1/notifications', $this->authHeaders());
        $checkResponse->assertStatus(200)
            ->assertJsonPath('unread_count', 0);
    }

    #[Test]
    public function it_can_show_shared_book_detail(): void
    {
        $book = \App\Models\SharedBook::create([
            'owner_id'    => $this->user->id,
            'name'        => 'Kas Bersama Tim',
            'description' => 'Untuk operasional',
        ]);

        $member = \App\Models\User::factory()->create();
        \App\Models\SharedBookMember::create([
            'shared_book_id' => $book->id,
            'user_id'        => $member->id,
            'role'           => 'member',
        ]);

        $response = $this->getJson('/api/mobile/v1/shared-books/' . $book->id, $this->authHeaders());
        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Kas Bersama Tim');

        $this->assertCount(1, $response->json('data.members'));
    }

    #[Test]
    public function it_supports_mobile_web_session_bridge(): void
    {
        // Buat mobile web session
        $session = \App\Models\MobileWebSession::createSession($this->user, 'dashboard');
        $this->assertNotEmpty($session->token);

        // Buka link bridge di web
        $cleanToken = str_replace('mrmobsess_', '', $session->token);
        $response = $this->get('/mrmobsess_' . $cleanToken . '/dashboard');
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);
    }
}
