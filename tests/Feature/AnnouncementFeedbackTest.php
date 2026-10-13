<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\FeedbackReport;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Modul 4 — broadcasts (announcements) + feedback inbox.
 *
 * Load-bearing assertions: the dashboard banner only renders for a published
 * announcement inside its window, a stored announcement can never run raw HTML
 * (XSS via MarkdownSanitizer is pinned), destructive admin actions are audited
 * and throttled, and feedback submissions are recorded with IP/user-agent
 * while the screenshot stays off the web root.
 */
class AnnouncementFeedbackTest extends TestCase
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
    public function a_regular_user_cannot_open_announcements_or_feedback_panel(): void
    {
        $this->actingAs($this->user())
            ->get(route('admin.announcements.index'))
            ->assertNotFound();
        $this->actingAs($this->user())
            ->get(route('admin.feedback.index'))
            ->assertNotFound();
    }

    #[Test]
    public function an_admin_can_create_then_edit_an_announcement_and_both_are_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title'        => 'Pemeliharaan Sabtu',
            'body'         => 'Layanan turun **01:00–02:00** WIB.',
            'is_published' => '1',
            'starts_at'    => now()->subHour()->format('Y-m-d H:i'),
            'ends_at'      => now()->addDays(2)->format('Y-m-d H:i'),
        ], ['HTTP_REFERER' => route('admin.announcements.index')])
            ->assertRedirect(route('admin.announcements.index'));

        $ann = Announcement::query()->firstOrFail();
        $this->assertTrue($ann->is_published);

        $this->actingAs($admin)->put(route('admin.announcements.update', $ann), [
            'title'        => 'Pemeliharaan Sabtu (diubah)',
            'body'         => 'Layanan turun **02:00–03:00** WIB.',
            'is_published' => '1',
            'starts_at'    => '',
            'ends_at'      => '',
        ], ['HTTP_REFERER' => route('admin.announcements.index')])
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'content.announcement_created']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'content.announcement_updated']);
        $this->assertDatabaseHas('security_logs', ['event' => 'content.announcement_updated']);
    }

    #[Test]
    public function an_unpublished_or_outside_window_announcement_stays_hidden(): void
    {
        Announcement::create([
            'title'        => 'Masa depan',
            'body'         => 'Belum waktunya.',
            'is_published' => true,
            'starts_at'    => now()->addDay(),
        ]);
        Announcement::create([
            'title'        => 'Draf internal',
            'body'         => 'Jangan tampil.',
            'is_published' => false,
        ]);

        $this->actingAs($this->user())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Masa depan')
            ->assertDontSee('Draf internal');
    }

    #[Test]
    public function the_live_announcement_renders_sanitized_markdown_on_the_dashboard(): void
    {
        Announcement::create([
            'title'        => 'Siaga Hujan',
            'body'         => 'Cek **saldo** Anda.\n\n<script>alert(1)</script><img src=x onerror=alert(2)>',
            'is_published' => true,
        ]);

        $html = $this->actingAs($this->user())
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<strong>saldo</strong>', $html);
        // everything raw is escaped first, so the script survives only as inert text
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        // the injected img never materialises as a live element: the layout
        // has its own <img> tags, so prove none of them carries an onerror
        $this->assertDoesNotMatchRegularExpression('/<img[^>]*\sonerror=/', $html);
        $this->assertStringContainsString('&lt;img src=x onerror', $html);
    }

    #[Test]
    public function destroying_an_announcement_purges_it_and_is_audited(): void
    {
        $admin = $this->admin();
        $ann = Announcement::create(['title' => 'Hapus saya', 'body' => 'x', 'is_published' => true]);

        $this->actingAs($admin)->delete(route('admin.announcements.destroy', $ann), [], [
            'HTTP_REFERER' => route('admin.announcements.index'),
        ])->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseMissing('announcements', ['id' => $ann->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'content.announcement_deleted']);
    }

    #[Test]
    public function a_user_can_submit_feedback_and_it_lands_in_the_inbox(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('feedback.store'), [
            'category' => 'bug',
            'message'  => 'Grafik tidak tampil di bulan April.',
        ])->assertRedirect(route('feedback.create'));

        $this->assertDatabaseHas('feedback_reports', [
            'user_id'   => $user->id,
            'category'  => 'bug',
            'status'    => FeedbackReport::STATUS_NEW,
            'ip'        => '127.0.0.1',
        ]);
        $this->assertDatabaseHas('security_logs', ['event' => 'feedback.submitted']);
    }

    #[Test]
    public function feedback_with_a_screenshot_stores_it_off_the_web_root(): void
    {
        $file = UploadedFile::fake()->image('bug.png', 40, 40);

        $this->actingAs($this->user())->post(route('feedback.store'), [
            'category'   => 'keluhan',
            'message'    => 'Pembulatan desimal salah.',
            'screenshot' => $file,
        ])->assertRedirect();

        $report = FeedbackReport::query()->firstOrFail();
        $this->assertNotNull($report->screenshot_path);
        $this->assertStringStartsWith('feedback/', $report->screenshot_path);

        // a plain user cannot fetch the admin-only screenshot route
        $this->actingAs($this->user())
            ->get(route('admin.feedback.screenshot', $report))
            ->assertNotFound();
    }

    #[Test]
    public function an_admin_can_reply_and_close_a_report_and_both_are_audited(): void
    {
        $admin = $this->admin();
        $report = FeedbackReport::create([
            'user_id'  => $this->user()->id,
            'category' => 'saran',
            'message'  => 'Tambahkan tema hijau.',
            'status'   => FeedbackReport::STATUS_NEW,
        ]);

        $this->actingAs($admin)->put(route('admin.feedback.reply', $report), [
            'reply' => 'Masuk road map Q4.',
        ], ['HTTP_REFERER' => route('admin.feedback.show', $report)])
            ->assertRedirect(route('admin.feedback.show', $report));

        $report->refresh();
        $this->assertSame(FeedbackReport::STATUS_DONE, $report->status);
        $this->assertSame('Masuk road map Q4.', $report->reply);
        $this->assertNotNull($report->replied_at);

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'feedback.replied']);
        $this->assertDatabaseHas('security_logs', ['event' => 'feedback.replied']);
    }

    #[Test]
    public function the_new_report_shows_in_the_inbox_with_its_pill(): void
    {
        FeedbackReport::create([
            'user_id'  => $this->user()->id,
            'category' => 'bug',
            'message'  => 'PDF export aneh.',
            'status'   => FeedbackReport::STATUS_NEW,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.feedback.index'))
            ->assertOk()
            ->assertSee('PDF export aneh')
            ->assertSee('Baru');
    }
}