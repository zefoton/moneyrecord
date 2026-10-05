<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->post("/admin/pengguna/{$other->id}/status")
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
            ->post("/admin/pengguna/{$superAdmin->id}/status")
            ->assertRedirect();

        $this->assertFalse($superAdmin->fresh()->is_suspended);
    }

    #[Test]
    public function a_suspended_user_is_logged_out_and_locked_out(): void
    {
        $superAdmin = $this->superAdmin();
        $target = $this->user();

        $this->actingAs($superAdmin)->post("/admin/pengguna/{$target->id}/status");

        $response = $this->actingAs($target->fresh())->get('/dashboard');
        $response->assertRedirect(route('login'));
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
}
