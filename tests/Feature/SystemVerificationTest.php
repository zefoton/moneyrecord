<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Article;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Debt;
use App\Models\FeedbackReport;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SystemVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $admin;
    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => UserRole::User,
        ]);

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);

        $this->superadmin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
        ]);
    }

    #[Test]
    public function all_public_and_guest_pages_render_ok(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/help')->assertOk();
        $this->get('/syarat-ketentuan')->assertOk();
        $this->get('/kebijakan-privasi')->assertOk();
        $this->get('/up')->assertOk();
    }

    #[Test]
    public function all_user_pages_render_ok(): void
    {
        $asset = Asset::create([
            'user_id' => $this->user->id,
            'name'    => 'Tabungan Bank',
            'type'    => 'bank',
            'balance' => 1000000,
        ]);

        $cat = Category::create([
            'user_id' => $this->user->id,
            'name'    => 'Makan',
            'type'    => 'expense',
            'icon'    => 'fa-solid fa-utensils',
            'color'   => '#ef4444',
        ]);

        $contact = Contact::create([
            'user_id' => $this->user->id,
            'name'    => 'Budi',
        ]);

        $trx = Transaction::create([
            'user_id'     => $this->user->id,
            'asset_id'    => $asset->id,
            'category_id' => $cat->id,
            'amount'      => 50000,
            'type'        => Transaction::TYPE_EXPENSE,
            'date'        => now()->toDateString(),
        ]);

        $debt = Debt::create([
            'user_id'    => $this->user->id,
            'asset_id'   => $asset->id,
            'contact_id' => $contact->id,
            'name'       => 'Pinjaman Budi',
            'amount'     => 150000,
            'type'       => Debt::TYPE_HUTANG,
            'status'     => Debt::STATUS_UNPAID,
            'date'       => now()->toDateString(),
            'due_date'   => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($this->user);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('transactions.index'))->assertOk();
        $this->get(route('transactions.create'))->assertOk();
        $this->get(route('transactions.edit', $trx))->assertOk();
        $this->get(route('assets.index'))->assertOk();
        $this->get(route('categories.index'))->assertOk();
        $this->get(route('contacts.index'))->assertOk();
        $this->get(route('debts.index'))->assertOk();
        $this->get(route('debts.create'))->assertOk();
        $this->get(route('debts.edit', $debt))->assertOk();
        $this->get(route('shared.index'))->assertOk();
        $this->get(route('history.index'))->assertOk();
        $this->get(route('history.export.csv'))->assertOk();
        $this->get(route('history.export.pdf'))->assertOk();
        $this->get(route('analisis'))->assertOk();
        $this->get(route('feedback.create'))->assertOk();
        $this->get(route('profile'))->assertOk();
        $this->get(route('settings.index'))->assertOk();
        $this->get(route('settings.ai'))->assertOk();
        $this->get(route('settings.telegram'))->assertOk();
    }

    #[Test]
    public function all_admin_pages_render_ok_for_superadmin(): void
    {
        $article = Article::create([
            'author_id'     => $this->superadmin->id,
            'title'         => 'Panduan Mengelola Uang',
            'slug'          => 'panduan-mengelola-uang',
            'group'         => 'Umum',
            'summary'       => 'Ringkasan panduan.',
            'sections'      => [['heading' => 'Bagian 1', 'body' => ['Langkah awal.']]],
            'is_published'  => true,
            'display_order' => 1,
        ]);

        $announcement = Announcement::create([
            'title'        => 'Pemeliharaan Sistem',
            'body'         => 'Sistem akan diperbarui malam ini.',
            'is_published' => true,
        ]);

        $feedback = FeedbackReport::create([
            'user_id'  => $this->user->id,
            'category' => 'saran',
            'message'  => 'Tolong buat tampilan lebih bersih.',
            'status'   => FeedbackReport::STATUS_NEW,
        ]);

        $this->actingAs($this->superadmin);

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.articles.index'))->assertOk();
        $this->get(route('admin.articles.create'))->assertOk();
        $this->get(route('admin.articles.edit', $article))->assertOk();
        $this->get(route('admin.donasi.index'))->assertOk();
        $this->get(route('admin.announcements.index'))->assertOk();
        $this->get(route('admin.announcements.create'))->assertOk();
        $this->get(route('admin.announcements.edit', $announcement))->assertOk();
        $this->get(route('admin.feedback.index'))->assertOk();
        $this->get(route('admin.feedback.show', $feedback))->assertOk();
        $this->get(route('admin.email.index'))->assertOk();
        $this->get(route('admin.seo.index'))->assertOk();
        $this->get(route('admin.analitik.index'))->assertOk();
        $this->get(route('admin.sistem.index'))->assertOk();
        $this->get(route('admin.sistem.logs'))->assertOk();
        $this->get(route('admin.sistem.queue'))->assertOk();
    }

    #[Test]
    public function full_user_crud_flow_works(): void
    {
        $this->actingAs($this->user);

        // 1. Asset CRUD
        $response = $this->post(route('assets.store'), [
            'name'    => 'Dompet Tunai',
            'type'    => 'cash',
            'balance' => 250000,
        ]);
        $response->assertRedirect();
        $asset = Asset::where('user_id', $this->user->id)->where('name', 'Dompet Tunai')->firstOrFail();

        $this->put(route('assets.update', $asset), [
            'name'    => 'Dompet Tunai Harian',
            'type'    => 'cash',
            'balance' => 300000,
        ])->assertRedirect();
        $asset->refresh();
        $this->assertSame('Dompet Tunai Harian', $asset->name);

        // 2. Category CRUD
        $this->post(route('categories.store'), [
            'name'  => 'Transportasi',
            'type'  => 'expense',
            'icon'  => 'fa-solid fa-bus',
            'color' => '#3b82f6',
        ])->assertRedirect();
        $cat = Category::where('user_id', $this->user->id)->where('name', 'Transportasi')->firstOrFail();

        $this->put(route('categories.update', $cat), [
            'name'  => 'Transportasi Umum',
            'type'  => 'expense',
            'icon'  => 'fa-solid fa-train',
            'color' => '#2563eb',
        ])->assertRedirect();
        $cat->refresh();
        $this->assertSame('Transportasi Umum', $cat->name);

        // 3. Contact CRUD
        $this->post(route('contacts.store'), [
            'name'  => 'Ahmad',
            'phone' => '081299998888',
        ])->assertRedirect();
        $contact = Contact::where('user_id', $this->user->id)->where('name', 'Ahmad')->firstOrFail();

        $this->put(route('contacts.update', $contact), [
            'name'  => 'Ahmad Fauzi',
            'phone' => '081299998888',
        ])->assertRedirect();
        $contact->refresh();
        $this->assertSame('Ahmad Fauzi', $contact->name);

        // 4. Transaction CRUD
        $this->post(route('transactions.store'), [
            'asset_id'    => $asset->id,
            'category_id' => $cat->id,
            'amount'      => 45000,
            'type'        => Transaction::TYPE_EXPENSE,
            'date'        => now()->toDateString(),
            'description' => 'Tiket bus',
        ])->assertRedirect();
        $trx = Transaction::where('user_id', $this->user->id)->where('description', 'Tiket bus')->firstOrFail();

        $this->put(route('transactions.update', $trx), [
            'asset_id'    => $asset->id,
            'category_id' => $cat->id,
            'amount'      => 50000,
            'type'        => Transaction::TYPE_EXPENSE,
            'date'        => now()->toDateString(),
            'description' => 'Tiket bus pulang pergi',
        ])->assertRedirect();
        $trx->refresh();
        $this->assertSame(50000, (int) $trx->amount);

        $this->delete(route('transactions.destroy', $trx))->assertRedirect();
        $this->assertDatabaseMissing('transactions', ['id' => $trx->id]);

        // 5. Debt CRUD
        $this->post(route('debts.store'), [
            'asset_id'    => $asset->id,
            'contact_id'  => $contact->id,
            'name'        => 'Pinjaman Teman',
            'amount'      => 100000,
            'type'        => Debt::TYPE_HUTANG,
            'date'        => now()->toDateString(),
            'due_date'    => now()->addDays(10)->toDateString(),
            'description' => 'Pinjam uang teman',
        ])->assertRedirect();
        $debt = Debt::where('user_id', $this->user->id)->where('contact_id', $contact->id)->firstOrFail();

        $this->put(route('debts.update', $debt), [
            'asset_id'    => $asset->id,
            'contact_id'  => $contact->id,
            'name'        => 'Pinjaman Teman Dua Minggu',
            'amount'      => 100000,
            'type'        => Debt::TYPE_HUTANG,
            'date'        => now()->toDateString(),
            'due_date'    => now()->addDays(14)->toDateString(),
            'description' => 'Pinjam uang teman dua minggu',
        ])->assertRedirect();

        $this->delete(route('debts.destroy', $debt))->assertRedirect();
        $this->assertDatabaseMissing('debts', ['id' => $debt->id]);

        // 6. Delete Category & Asset
        $this->delete(route('categories.destroy', $cat))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);

        $asset->update(['balance' => 0]);
        $this->delete(route('assets.destroy', $asset))->assertRedirect();
        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
    }

    #[Test]
    public function full_admin_crud_and_actions_work(): void
    {
        $this->actingAs($this->superadmin);

        // 1. Article CRUD
        $this->post(route('admin.articles.store'), [
            'title'        => 'Artikel Baru Testing',
            'group'        => 'Fitur',
            'summary'      => 'Ringkasan artikel baru.',
            'sections'     => [['heading' => 'Judul 1', 'body' => ['Baris 1']]],
            'is_published' => true,
        ])->assertRedirect();
        $article = Article::where('title', 'Artikel Baru Testing')->firstOrFail();

        $this->put(route('admin.articles.update', $article), [
            'title'        => 'Artikel Baru Diperbarui',
            'group'        => 'Fitur',
            'summary'      => 'Ringkasan artikel baru update.',
            'sections'     => [['heading' => 'Judul 1', 'body' => ['Baris 1 edit']]],
            'is_published' => true,
        ])->assertRedirect();
        $article->refresh();
        $this->assertSame('Artikel Baru Diperbarui', $article->title);

        $this->delete(route('admin.articles.destroy', $article))->assertRedirect();
        $this->assertDatabaseMissing('articles', ['id' => $article->id]);

        // 2. Announcement CRUD
        $this->post(route('admin.announcements.store'), [
            'title'        => 'Info Update',
            'body'         => 'Akan ada update sistem.',
            'is_published' => '1',
        ])->assertRedirect();
        $ann = Announcement::where('title', 'Info Update')->firstOrFail();

        $this->put(route('admin.announcements.update', $ann), [
            'title'        => 'Info Update Sukses',
            'body'         => 'Update sistem telah selesai.',
            'is_published' => '1',
        ])->assertRedirect();
        $ann->refresh();
        $this->assertSame('Info Update Sukses', $ann->title);

        $this->delete(route('admin.announcements.destroy', $ann))->assertRedirect();
        $this->assertDatabaseMissing('announcements', ['id' => $ann->id]);

        // 3. Feedback reply & mark done
        $fb = FeedbackReport::create([
            'user_id'  => $this->user->id,
            'category' => 'saran',
            'message'  => 'Fitur export PDF sangat membantu!',
            'status'   => FeedbackReport::STATUS_NEW,
        ]);

        $this->put(route('admin.feedback.reply', $fb), [
            'reply' => 'Terima kasih atas masukannya!',
        ])->assertRedirect();
        $fb->refresh();
        $this->assertSame('Terima kasih atas masukannya!', $fb->reply);

        $this->put(route('admin.feedback.done', $fb))->assertRedirect();
        $fb->refresh();
        $this->assertSame(FeedbackReport::STATUS_DONE, $fb->status);

        $this->put(route('admin.feedback.reopen', $fb))->assertRedirect();
        $fb->refresh();
        $this->assertSame(FeedbackReport::STATUS_READ, $fb->status);
    }
}
