<?php

namespace Tests\Feature;

use App\Models\AiChat;
use App\Models\AiSetting;
use App\Models\Article;
use App\Models\Asset;
use App\Models\BudgetSetting;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Debt;
use App\Models\TelegramSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\AdminAuditLog;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Role-based access to the admin panel.
 *
 * The most important assertion is the last one: the owner account must be
 * impossible to remove or demote, or the panel could be locked out forever.
 */
class AdminAccessTest extends TestCase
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

    /**
     * Drop any acting user and wipe the session so the next request really is
     * a guest. Needed before a /login POST, because RedirectIfAuthenticated
     * answers any authenticated request with a dashboard redirect and the
     * controller would never run.
     */
    private function guestAgain(): void
    {
        Auth::logout();
        auth()->forgetGuards();
        session()->flush();
    }

    #[Test]
    public function guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/pengguna')->assertRedirect(route('login'));
    }

    #[Test]
    public function regular_users_get_404_on_every_admin_page(): void
    {
        // 404 rather than 403, so the panel's existence is not disclosed.
        $this->actingAs($this->user());

        $this->get('/admin')->assertNotFound();
        $this->get('/admin/artikel')->assertNotFound();
        $this->get('/admin/pengguna')->assertNotFound();
    }

    #[Test]
    public function admins_reach_the_panel(): void
    {
        $this->withoutExceptionHandling();
        $this->actingAs($this->admin());

        $this->get('/admin')->assertOk();
        $this->get('/admin/artikel')->assertOk();
        $this->get('/admin/artikel/tambah')->assertOk();
        $this->get('/admin/pengguna')->assertOk();
    }

    #[Test]
    public function superadmin_reaches_the_panel(): void
    {
        $this->actingAs($this->superAdmin());

        $this->get('/admin')->assertOk();
        $this->get('/admin/pengguna')->assertOk();
    }

    #[Test]
    public function only_superadmin_may_change_roles(): void
    {
        $admin = $this->admin();
        $target = $this->user();

        $this->actingAs($admin)
            ->put("/admin/pengguna/{$target->id}/peran", ['role' => 'admin'])
            ->assertRedirect();

        $this->assertSame(UserRole::User, $target->fresh()->roleEnum());
    }

    #[Test]
    public function superadmin_may_change_roles(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->put("/admin/pengguna/{$target->id}/peran", ['role' => 'admin'])
            ->assertRedirect();

        $this->assertSame(UserRole::Admin, $target->fresh()->roleEnum());
    }

    #[Test]
    public function the_owner_account_cannot_be_deleted(): void
    {
        $superAdmin = $this->superAdmin();
        $other = $this->superAdmin();   // a second owner still cannot be removed

        $this->actingAs($superAdmin)
            ->delete("/admin/pengguna/{$other->id}")
            ->assertRedirect();

        $this->assertNotNull(User::find($other->id));
    }

    #[Test]
    public function the_owner_account_cannot_be_suspended(): void
    {
        $superAdmin = $this->superAdmin();
        $other = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$other->id}/suspen", ['reason' => 'x'])
            ->assertRedirect();

        $this->assertFalse($other->fresh()->is_suspended);
    }

    #[Test]
    public function the_owner_account_cannot_be_demoted(): void
    {
        $superAdmin = $this->superAdmin();
        $other = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->put("/admin/pengguna/{$other->id}/peran", ['role' => 'user'])
            ->assertRedirect();

        $this->assertSame(UserRole::SuperAdmin, $other->fresh()->roleEnum());
    }

    #[Test]
    public function an_admin_cannot_delete_users(): void
    {
        $admin = $this->admin();
        $target = $this->user();

        $this->actingAs($admin)->delete("/admin/pengguna/{$target->id}")->assertRedirect();

        $this->assertNotNull(User::find($target->id));
    }

    #[Test]
    public function nobody_can_suspend_themselves(): void
    {
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$superAdmin->id}/suspen", ['reason' => 'x'])
            ->assertRedirect();

        $this->assertFalse($superAdmin->fresh()->is_suspended);
    }

    #[Test]
    public function a_suspended_user_is_logged_out_and_locked_out(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/suspen", ['reason' => 'melanggar aturan'])
            ->assertRedirect();
        $target->refresh();

        $this->assertTrue($target->isSuspended());
        $this->assertTrue($target->isBlocked());

        // Every live session of the account dies immediately (force logout).
        $this->actingAs($target)->get('/dashboard')->assertRedirect(route('login'));

        // And a brand-new login attempt is refused (lockout), with a security
        // log row explaining why.
        $this->guestAgain();
        $this->post('/login', ['username' => $target->username, 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertNull(Auth::user());
    }

    #[Test]
    public function an_admin_cannot_suspend_an_admin(): void
    {
        $admin = $this->admin();
        $other = $this->admin();

        $this->actingAs($admin)
            ->post("/admin/pengguna/{$other->id}/suspen", ['reason' => 'x'])
            ->assertRedirect();

        $this->assertFalse($other->fresh()->is_suspended);
    }

    #[Test]
    public function a_suspension_ending_in_the_past_is_rejected(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/suspen", [
                'reason' => 'x',
                'until'  => now()->subDay()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertFalse($target->fresh()->is_suspended);
    }

    #[Test]
    public function an_expired_suspension_releases_itself_on_login(): void
    {
        $target = $this->user();
        $target->forceFill([
            'is_suspended'      => true,
            'suspension_reason' => 'dulu',
            'suspended_until'   => now()->subDay(),
        ])->save();

        $this->post('/login', ['username' => $target->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($target);
        $this->assertFalse($target->fresh()->is_suspended);
    }

    #[Test]
    public function unsuspending_restores_access(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/suspen", ['reason' => 'muhasabah']);

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/batalkan-suspen")
            ->assertRedirect();

        $this->assertFalse($target->fresh()->isBlocked());

        $this->guestAgain();
        $this->post('/login', ['username' => $target->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    #[Test]
    public function only_superadmin_may_ban(): void
    {
        $admin = $this->admin();
        $target = $this->user();

        $this->actingAs($admin)
            ->post("/admin/pengguna/{$target->id}/ban", ['reason' => 'x'])
            ->assertRedirect();

        $this->assertFalse($target->fresh()->isBlocked());
    }

    #[Test]
    public function a_ban_locks_the_account_until_unbanned(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/ban", ['reason' => 'spam'])
            ->assertRedirect();

        $target->refresh();
        $this->assertTrue($target->isBanned());
        $this->assertTrue($target->isBlocked());

        $this->guestAgain();
        $this->post('/login', ['username' => $target->username, 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertNull(Auth::user());

        // Only a superadmin can lift a permanent ban.
        $this->actingAs($this->admin())
            ->post("/admin/pengguna/{$target->id}/batalkan-ban")
            ->assertRedirect();
        $this->assertTrue($target->fresh()->isBanned());

        $this->guestAgain();
        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/batalkan-ban")
            ->assertRedirect();
        $this->assertFalse($target->fresh()->isBanned());

        $this->guestAgain();
        $this->post('/login', ['username' => $target->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    #[Test]
    public function force_logout_drops_every_session_row(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        DB::table('sessions')->insert([
            ['id' => 'aaa111', 'user_id' => $target->id, 'ip_address' => '1.2.3.4',
             'user_agent' => 't', 'payload' => 'P', 'last_activity' => time()],
            ['id' => 'bbb222', 'user_id' => $target->id, 'ip_address' => '5.6.7.8',
             'user_agent' => 't', 'payload' => 'P', 'last_activity' => time()],
        ]);

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/logout")
            ->assertRedirect();

        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
    }

    #[Test]
    public function resetting_a_password_locks_out_the_old_one_and_forces_logout(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/reset-password", [
                'password' => 'rahasia-baru-123',
                'password_confirmation' => 'rahasia-baru-123',
            ])
            ->assertRedirect();

        $this->assertFalse($target->fresh()->isBlocked());

        // Old password is dead…
        $this->guestAgain();
        $this->post('/login', ['username' => $target->username, 'password' => 'password'])
            ->assertSessionHasErrors('username');

        // …the new one works.
        $this->guestAgain();
        $this->post('/login', ['username' => $target->username, 'password' => 'rahasia-baru-123'])
            ->assertRedirect(route('dashboard'));

        $log = AdminAuditLog::where('action', 'user.password_reset')->latest('created_at')->first();
        $this->assertNotNull($log);
        $this->assertSame($superAdmin->id, $log->actor_id);
    }

    #[Test]
    public function an_admin_cannot_reset_passwords(): void
    {
        $admin = $this->admin();
        $target = $this->user();

        $this->actingAs($admin)
            ->post("/admin/pengguna/{$target->id}/reset-password", [
                'password' => 'rahasia-baru-123',
                'password_confirmation' => 'rahasia-baru-123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    #[Test]
    public function resetting_the_owner_password_is_refused(): void
    {
        $superAdmin = $this->superAdmin();
        $other = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$other->id}/reset-password", [
                'password' => 'rahasia-baru-123',
                'password_confirmation' => 'rahasia-baru-123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('password', $other->fresh()->password));
    }

    #[Test]
    public function an_admin_can_write_an_article_that_appears_in_help(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/artikel', [
            'title' => 'Panduan Singkat',
            'group' => 'Mulai',
            'summary' => 'Ringkasan langkah awal.',
            'is_published' => '1',
            'sections' => [
                ['heading' => 'Langkah Satu', 'body' => ['Baris pertama.', 'Baris kedua.']],
            ],
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::where('slug', 'panduan-singkat')->first();

        $this->assertNotNull($article);
        $this->assertTrue($article->is_published);

        // Visible to the public.
        $this->get('/help/panduan-singkat')->assertOk()->assertSee('Langkah Satu');
    }

    #[Test]
    public function an_unpublished_article_is_hidden_from_the_public(): void
    {
        Article::create([
            'slug' => 'rahasia',
            'title' => 'Draft',
            'group' => 'Mulai',
            'icon' => 'fa-solid fa-file',
            'summary' => 'Belum terbit.',
            'sections' => [['heading' => 'Rahasia', 'body' => ['isi']]],
            'is_published' => false,
        ]);

        $this->get('/help/rahasia')->assertNotFound();
    }

    #[Test]
    public function an_article_crud_is_audited_and_throttled(): void
    {
        $admin = $this->admin();

        // create → audited
        $this->actingAs($admin)->post('/admin/artikel', [
            'title' => 'Panduan Audit',
            'group' => 'Mulai',
            'summary' => 'Ringkasan.',
            'is_published' => '1',
            'sections' => [['heading' => 'Langkah', 'body' => ['isi']]],
        ])->assertRedirect(route('admin.articles.index'));

        /** @var Article $article */
        $article = Article::where('slug', 'panduan-audit')->firstOrFail();

        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'content.article_created',
            'subject_type' => 'articles',
            'subject_id' => $article->id,
        ]);
        $this->assertDatabaseHas('security_logs', [
            'event' => 'content.article_created',
        ]);

        // update → audited with only the changed keys
        $this->actingAs($admin)->put('/admin/artikel/'.$article->id, [
            'title' => 'Panduan Audit Lagi',
            'group' => 'Mulai',
            'summary' => 'Ringkasan.',
            'is_published' => '1',
            'sections' => [['heading' => 'Langkah', 'body' => ['isi']]],
        ])->assertRedirect(route('admin.articles.index'));

        $log = AdminAuditLog::where('action', 'content.article_updated')->latest()->firstOrFail();
        $this->assertSame('Panduan Audit', $log->old_values['title']);
        $this->assertSame('Panduan Audit Lagi', $log->new_values['title']);
        $this->assertArrayNotHasKey('summary', $log->new_values);

        // destroy → audited
        $this->actingAs($admin)->delete('/admin/artikel/'.$article->id)
            ->assertRedirect();
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'content.article_deleted',
            'subject_id' => $article->id,
        ]);

        // destructive writes are throttle-limited (rate limiter leaks: reset).
        $hits = 0;
        foreach (range(1, 65) as $ignored) {
            $resp = $this->actingAs($admin)->post('/admin/artikel', [
                'title' => 'Spam '.$ignored,
                'group' => 'Mulai',
                'summary' => 'Ringkasan.',
                'sections' => [['heading' => 'Langkah', 'body' => ['isi']]],
            ]);
            if ($resp->status() === 429) {
                $hits++;
            }
        }
        $this->assertGreaterThan(0, $hits, 'article store must rate-limit bursts');
    }

    #[Test]
    public function article_slugs_are_made_unique_automatically(): void
    {
        $admin = $this->admin();

        foreach (range(1, 2) as $ignored) {
            $this->actingAs($admin)->post('/admin/artikel', [
                'title' => 'Judul Sama',
                'group' => 'Mulai',
                'summary' => 'Ringkasan.',
                'is_published' => '1',
                'sections' => [['heading' => 'Bagian', 'body' => ['isi']]],
            ]);
        }

        $slugs = Article::where('title', 'Judul Sama')->pluck('slug')->all();

        $this->assertCount(2, $slugs);
        $this->assertSame($slugs, array_unique($slugs));
    }

    /**
     * The panel's answer to "who changed this?" has to be a query, not a guess.
     * Asserted on the actual stored row — including both sides of the change —
     * because an entry that only names the action cannot answer the question.
     */
    #[Test]
    public function a_role_change_is_audited_with_the_previous_role(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->put("/admin/pengguna/{$target->id}/peran", ['role' => 'admin'])
            ->assertRedirect();

        $log = AdminAuditLog::latest('created_at')->first();

        $this->assertNotNull($log);
        $this->assertSame('user.role_changed', $log->action);
        $this->assertSame($superAdmin->id, $log->actor_id);
        $this->assertSame('users', $log->subject_type);
        $this->assertSame($target->id, $log->subject_id);
        $this->assertSame('user', $log->old_values['role']);
        $this->assertSame('admin', $log->new_values['role']);
    }

    /**
     * A refused action must not leave a row claiming it happened — the trail
     * has to be trustworthy about outcomes, not merely full.
     */
    #[Test]
    public function a_refused_role_change_is_not_audited_as_if_it_succeeded(): void
    {
        $admin = $this->admin();
        $target = $this->user();

        $this->actingAs($admin)
            ->put("/admin/pengguna/{$target->id}/peran", ['role' => 'admin'])
            ->assertRedirect();

        $this->assertSame(UserRole::User, $target->fresh()->roleEnum());
        $this->assertSame(0, AdminAuditLog::count());
    }

    #[Test]
    public function deleting_a_user_records_who_it_was(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();
        $name = $target->username;
        $email = $target->email;

        // Two-step confirmation is enforced server-side: the exact username
        // must be typed in, so a wrong one leaves the account untouched.
        $this->actingAs($superAdmin)
            ->delete("/admin/pengguna/{$target->id}", ['confirm' => 'bukan-'.$name])
            ->assertRedirect();
        $this->assertNotNull(User::find($target->id));

        $this->actingAs($superAdmin)
            ->delete("/admin/pengguna/{$target->id}", ['confirm' => $name])
            ->assertRedirect();

        $this->assertNull(User::find($target->id));

        // The row is all that survives of the account, so the identity must be
        // readable from it directly rather than resolved through a foreign key
        // that no longer points anywhere.
        $log = AdminAuditLog::latest('created_at')->first();

        $this->assertNotNull($log);
        $this->assertSame('user.deleted', $log->action);
        $this->assertSame($name, $log->old_values['username']);
        $this->assertSame($email, $log->old_values['email']);
        $this->assertStringContainsString($name, (string) $log->summary);
    }

    /**
     * The audit table is readable by staff, so a password passed through an
     * admin action must never land in it in any form.
     */
    #[Test]
    public function creating_a_user_does_not_write_the_password_to_the_audit_log(): void
    {
        $superAdmin = $this->superAdmin();
        $password = 'password-rahasia-99';

        $this->actingAs($superAdmin)
            ->post('/admin/pengguna', [
                'nama_lengkap' => 'Tester Audit',
                'username'     => 'tester_audit',
                'email'        => 'tester_audit@example.test',
                'password'     => $password,
                'password_confirmation' => $password,
                'role'         => 'user',
            ])
            ->assertRedirect();

        $this->assertNotNull(User::where('username', 'tester_audit')->first());

        $log = AdminAuditLog::latest('created_at')->first();

        $this->assertNotNull($log);
        $this->assertSame('user.created', $log->action);
        $this->assertSame('tester_audit', $log->new_values['username']);
        $this->assertStringNotContainsString(
            $password,
            (string) json_encode([$log->old_values, $log->new_values, $log->summary])
        );
    }

    #[Test]
    public function the_panel_can_create_an_admin_account(): void
    {
        // Regression: `role` used to be missing from User::$fillable, so a
        // "Buat Akun" with role=admin silently created a regular user.
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->post('/admin/pengguna', [
                'nama_lengkap' => 'Admin Baru',
                'username'     => 'admin_baru',
                'email'        => 'admin_baru@example.test',
                'password'     => 'password-123',
                'password_confirmation' => 'password-123',
                'role'         => 'admin',
            ])
            ->assertRedirect();

        $created = User::where('username', 'admin_baru')->first();
        $this->assertNotNull($created);
        $this->assertSame(UserRole::Admin, $created->roleEnum());
    }

    #[Test]
    public function updating_a_user_edits_the_profile_and_audits_the_change(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)
            ->put("/admin/pengguna/{$target->id}", [
                'nama_lengkap' => 'Nama Baru',
                'username'     => $target->username,
                'email'        => $target->email,
                'no_tlpn'      => '081234567890',
            ])
            ->assertRedirect();

        $fresh = $target->fresh();
        $this->assertSame('Nama Baru', $fresh->nama_lengkap);
        $this->assertSame('081234567890', $fresh->no_tlpn);

        $log = AdminAuditLog::where('action', 'user.updated')->latest('created_at')->first();
        $this->assertNotNull($log);
        $this->assertSame('Nama Baru', $log->new_values['nama_lengkap']);
    }

    #[Test]
    public function an_admin_cannot_edit_an_admin_profile(): void
    {
        $admin = $this->admin();
        $other = $this->admin();

        $this->actingAs($admin)
            ->put("/admin/pengguna/{$other->id}", [
                'nama_lengkap' => 'Hacked',
                'username'     => $other->username,
                'email'        => $other->email,
            ])
            ->assertRedirect();

        $this->assertNotSame('Hacked', $other->fresh()->nama_lengkap);
    }

    #[Test]
    public function impersonation_is_superadmin_only_and_fully_audited(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        // Staff cannot impersonate.
        $this->actingAs($this->admin())
            ->post("/admin/pengguna/{$target->id}/impersonate")
            ->assertRedirect();
        $this->assertNull(session('impersonator_id'));

        // Superadmin can; the session becomes the target's.
        $response = $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$target->id}/impersonate")
            ->assertRedirect(route('dashboard'));

        $this->assertSame(session('impersonator_id'), $superAdmin->id);

        // Both the admin audit log and the security log are written.
        $audit = AdminAuditLog::where('action', 'user.impersonated')->latest('created_at')->first();
        $this->assertNotNull($audit);
        $this->assertSame($superAdmin->id, $audit->actor_id);
        $this->assertSame($target->id, $audit->subject_id);

        $security = \App\Models\SecurityLog::where('event', 'account.impersonated')->latest('created_at')->first();
        $this->assertNotNull($security);
        $this->assertSame($target->id, $security->user_id);

        // The banner route is reachable while impersonating (target is only a
        // regular user — /admin would 404 it).
        $this->post(route('impersonate.stop'))->assertRedirect(route('admin.users.index'));

        $this->assertAuthenticatedAs($superAdmin);
        $this->assertNull(session('impersonator_id'));

        $ended = AdminAuditLog::where('action', 'user.impersonation_ended')->latest('created_at')->first();
        $this->assertNotNull($ended);
    }

    #[Test]
    public function cannot_impersonate_an_admin_or_a_blocked_user(): void
    {
        $superAdmin = $this->superAdmin();
        $admin = $this->admin();
        $blocked = $this->user();
        $blocked->forceFill(['is_suspended' => true, 'suspension_reason' => 'x'])->save();

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$admin->id}/impersonate")
            ->assertRedirect();
        $this->assertNull(session('impersonator_id'));

        $this->actingAs($superAdmin)
            ->post("/admin/pengguna/{$blocked->id}/impersonate")
            ->assertRedirect();
        $this->assertNull(session('impersonator_id'));
    }

    #[Test]
    public function gdpr_delete_purges_every_relation(): void
    {
        $superAdmin = $this->superAdmin();
        $target = User::factory()->create(['onboarding_completed_at' => now()]);

        $asset = Asset::create(['user_id' => $target->id, 'name' => 'Cash', 'balance' => 1000, 'type' => 'cash', 'display_order' => 1]);
        $expense = Category::create(['user_id' => $target->id, 'name' => 'Makan', 'type' => 'expense', 'display_order' => 1]);
        $income = Category::create(['user_id' => $target->id, 'name' => 'Gaji', 'type' => 'income', 'display_order' => 2]);
        Transaction::create([
            'user_id' => $target->id, 'asset_id' => $asset->id, 'category_id' => $expense->id,
            'type' => 'expense', 'amount' => 1000, 'date' => now()->toDateString(), 'note' => 'x',
        ]);
        $debt = Debt::create(['user_id' => $target->id, 'asset_id' => $asset->id, 'type' => 'hutang', 'name' => 'Toko', 'amount' => 5000, 'date' => now()->toDateString()]);
        Contact::create(['user_id' => $target->id, 'name' => 'Budi', 'type' => 'supplier']);
        Asset::create(['user_id' => $target->id, 'name' => 'E-Money', 'balance' => 0, 'type' => 'cash', 'display_order' => 2]);
        AiSetting::create(['user_id' => $target->id, 'enabled' => true, 'provider' => 'openai', 'api_key' => 'x', 'model' => 'gpt-4o-mini']);
        TelegramSetting::create(['user_id' => $target->id, 'enabled' => true, 'bot_token' => 'x', 'chat_id' => 'y']);
        BudgetSetting::create(['user_id' => $target->id, 'budget' => 100000, 'month' => '2026-10']);
        AiChat::create(['user_id' => $target->id, 'role' => 'assistant', 'content' => 'halo']);
        DB::table('sessions')->insert([
            ['id' => 'ccc333', 'user_id' => $target->id, 'ip_address' => null,
             'user_agent' => null, 'payload' => 'P', 'last_activity' => time()],
        ]);
        DB::table('login_attempts')->insert([
            ['identifier' => $target->username, 'ip_address' => '1.2.3.4', 'attempted_at' => now()],
            ['identifier' => $target->email, 'ip_address' => '1.2.3.4', 'attempted_at' => now()],
        ]);

        $this->actingAs($superAdmin)
            ->delete("/admin/pengguna/{$target->id}", ['confirm' => $target->username])
            ->assertRedirect();

        $this->assertNull(User::find($target->id));
        $this->assertSame(0, Asset::where('user_id', $target->id)->count());
        $this->assertSame(0, Category::where('user_id', $target->id)->count());
        $this->assertSame(0, Transaction::where('user_id', $target->id)->count());
        $this->assertSame(0, Debt::where('user_id', $target->id)->count());
        $this->assertSame(0, Contact::where('user_id', $target->id)->count());
        $this->assertSame(0, AiSetting::where('user_id', $target->id)->count());
        $this->assertSame(0, TelegramSetting::where('user_id', $target->id)->count());
        $this->assertSame(0, BudgetSetting::where('user_id', $target->id)->count());
        $this->assertSame(0, AiChat::where('user_id', $target->id)->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
        $this->assertSame(0, DB::table('login_attempts')->count());
    }

    #[Test]
    public function the_user_directory_shows_verification_and_last_login(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();
        $target->forceFill([
            'last_login_at' => now()->subDay(),
            'email_verified_at' => now(),
        ])->save();

        $this->actingAs($superAdmin)
            ->get('/admin/pengguna')
            ->assertOk()
            ->assertSee($target->username)
            ->assertSee('Terverifikasi')
            ->assertSee($target->last_login_at->format('d M Y'));
    }

    #[Test]
    public function a_successful_login_records_last_login_at(): void
    {
        $target = $this->user();

        $this->post('/login', ['username' => $target->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($target->fresh()->last_login_at);
    }

    #[Test]
    public function admin_can_crud_changelog(): void
    {
        $admin = $this->admin();

        // 1. View changelog list
        $this->actingAs($admin)
            ->get('/admin/changelog')
            ->assertOk()
            ->assertSee('Catatan Rilis (Changelog)');

        // 2. Create new changelog entry
        $response = $this->actingAs($admin)
            ->post('/admin/changelog', [
                'version' => 'v3.1.0',
                'title' => 'Pembaruan Fitur Baru',
                'badge' => 'Major Update',
                'description' => 'Deskripsi pembaruan rilis',
                'release_date' => now()->toDateString(),
                'display_order' => 0,
                'is_published' => '1',
                'items' => "🟢 Baru - Fitur ekspor otomatis\n🔵 Peningkatan - Tampilan lebih rapi",
            ]);
        $response->assertRedirect('/admin/changelog');

        $this->assertDatabaseHas('changelogs', [
            'version' => 'v3.1.0',
            'title' => 'Pembaruan Fitur Baru',
        ]);

        $entry = \App\Models\Changelog::where('version', 'v3.1.0')->first();
        $this->assertNotNull($entry);

        // 3. Edit changelog
        $this->actingAs($admin)
            ->get("/admin/changelog/{$entry->id}/edit")
            ->assertOk()
            ->assertSee('v3.1.0');

        $this->actingAs($admin)
            ->put("/admin/changelog/{$entry->id}", [
                'version' => 'v3.1.1',
                'title' => 'Pembaruan Patch',
                'badge' => 'Patch',
                'description' => 'Deskripsi update',
                'release_date' => now()->toDateString(),
                'display_order' => 1,
                'is_published' => '1',
                'items' => "🟠 Perbaikan - Bug minor terselesaikan",
            ])
            ->assertRedirect('/admin/changelog');

        $this->assertDatabaseHas('changelogs', [
            'version' => 'v3.1.1',
            'title' => 'Pembaruan Patch',
        ]);

        // 4. Delete changelog
        $this->actingAs($admin)
            ->delete("/admin/changelog/{$entry->id}")
            ->assertRedirect('/admin/changelog');

        $this->assertDatabaseMissing('changelogs', [
            'id' => $entry->id,
        ]);
    }
}
