<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\SharedBook;
use App\Models\SharedBookFundRequest;
use App\Models\SharedBookMember;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedBookFundWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private SharedBook $book;
    private Asset $sharedAsset;
    private Asset $ownerPersonalAsset;
    private Asset $memberPersonalAsset;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['username' => 'owner_user', 'nama_lengkap' => 'Owner User']);
        $this->member = User::factory()->create(['username' => 'member_user', 'nama_lengkap' => 'Member User']);

        $this->book = SharedBook::create([
            'owner_id'    => $this->owner->id,
            'name'        => 'Proyek Liburan',
            'description' => 'Kas liburan bersama',
        ]);

        SharedBookMember::create([
            'shared_book_id' => $this->book->id,
            'user_id'        => $this->owner->id,
            'role'           => 'owner',
        ]);

        SharedBookMember::create([
            'shared_book_id' => $this->book->id,
            'user_id'        => $this->member->id,
            'role'           => 'member',
        ]);

        $this->sharedAsset = Asset::create([
            'user_id'        => $this->owner->id,
            'shared_book_id' => $this->book->id,
            'name'           => 'Kas Bersama',
            'type'           => 'cash',
            'balance'        => 500000,
        ]);

        $this->ownerPersonalAsset = Asset::create([
            'user_id'        => $this->owner->id,
            'shared_book_id' => null,
            'name'           => 'BCA Owner',
            'type'           => 'bank',
            'balance'        => 1000000,
        ]);

        $this->memberPersonalAsset = Asset::create([
            'user_id'        => $this->member->id,
            'shared_book_id' => null,
            'name'           => 'Mandiri Member',
            'type'           => 'bank',
            'balance'        => 800000,
        ]);
    }

    public function test_expense_deducts_only_shared_asset_and_not_personal_asset(): void
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('shared.transactions.store', $this->book), [
            'type'        => 'expense',
            'amount'      => 150000,
            'date'        => now()->toDateString(),
            'asset_id'    => 'shared:' . $this->sharedAsset->id,
            'description' => 'Beli bensin bersama',
        ]);

        $response->assertRedirect();

        // 1. Kas bersama berkurang: 500.000 - 150.000 = 350.000
        $this->assertEquals(350000, (float) $this->sharedAsset->fresh()->balance);

        // 2. Aset pribadi owner TIDAK tersentuh: tetap 1.000.000
        $this->assertEquals(1000000, (float) $this->ownerPersonalAsset->fresh()->balance);

        // 3. Transaksi di buku bersama tercatat
        $this->assertDatabaseHas('transactions', [
            'shared_book_id' => $this->book->id,
            'type'           => 'expense',
            'amount'         => 150000,
        ]);

        // 4. TIDAK ADA transaksi pengeluaran pribadi yang dicatat untuk pengeluaran kas bersama
        $this->assertDatabaseMissing('transactions', [
            'user_id'        => $this->owner->id,
            'shared_book_id' => null,
            'amount'         => 150000,
        ]);
    }

    public function test_income_from_personal_asset_deducts_personal_and_adds_to_shared(): void
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('shared.transactions.store', $this->book), [
            'type'        => 'income',
            'income_mode' => 'personal',
            'amount'      => 200000,
            'date'        => now()->toDateString(),
            'asset_id'    => 'personal:' . $this->ownerPersonalAsset->id,
            'description' => 'Iuran pertama owner',
        ]);

        $response->assertRedirect();

        // 1. Saldo aset pribadi owner berkurang: 1.000.000 - 200.000 = 800.000
        $this->assertEquals(800000, (float) $this->ownerPersonalAsset->fresh()->balance);

        // 2. Saldo kas bersama bertambah: 500.000 + 200.000 = 700.000
        $this->assertEquals(700000, (float) $this->sharedAsset->fresh()->balance);

        // 3. Transaksi pengeluaran pribadi tercatat (kategori Catat Bersama)
        $this->assertDatabaseHas('transactions', [
            'user_id'        => $this->owner->id,
            'shared_book_id' => null,
            'type'           => 'expense',
            'amount'         => 200000,
        ]);

        // 4. Transaksi pemasukan kas bersama tercatat
        $this->assertDatabaseHas('transactions', [
            'shared_book_id' => $this->book->id,
            'type'           => 'income',
            'amount'         => 200000,
        ]);
    }

    public function test_fund_request_lifecycle(): void
    {
        // 1. Owner request dana Rp 100.000 ke Member
        $this->actingAs($this->owner);

        $res1 = $this->post(route('shared.fund-requests.store', $this->book), [
            'target_user_id' => $this->member->id,
            'amount'         => 100000,
            'description'    => 'Uang iuran sewa vila',
        ]);

        $res1->assertRedirect();

        $fundRequest = SharedBookFundRequest::where('shared_book_id', $this->book->id)->first();
        $this->assertNotNull($fundRequest);
        $this->assertEquals('pending', $fundRequest->status);
        $this->assertEquals(100000, (float) $fundRequest->amount);
        $this->assertEquals($this->member->id, $fundRequest->target_user_id);

        // 2. Member melihat dan menyetujui (Accept) dengan memotong aset pribadinya
        $this->actingAs($this->member);

        $res2 = $this->post(route('shared.fund-requests.accept', [$this->book, $fundRequest]), [
            'asset_id' => 'personal:' . $this->memberPersonalAsset->id,
        ]);

        $res2->assertRedirect();

        // 3. Status permintaan menjadi accepted
        $fundRequest->refresh();
        $this->assertEquals('accepted', $fundRequest->status);
        $this->assertNotNull($fundRequest->responded_at);

        // 4. Saldo member berkurang: 800.000 - 100.000 = 700.000
        $this->assertEquals(700000, (float) $this->memberPersonalAsset->fresh()->balance);

        // 5. Saldo kas bersama bertambah: 500.000 + 100.000 = 600.000
        $this->assertEquals(600000, (float) $this->sharedAsset->fresh()->balance);

        // 6. Transaksi pengeluaran pribadi member tercatat
        $this->assertDatabaseHas('transactions', [
            'user_id'        => $this->member->id,
            'shared_book_id' => null,
            'type'           => 'expense',
            'amount'         => 100000,
        ]);

        // 7. Transaksi pemasukan kas bersama tercatat
        $this->assertDatabaseHas('transactions', [
            'shared_book_id' => $this->book->id,
            'type'           => 'income',
            'amount'         => 100000,
        ]);
    }

    public function test_member_can_reject_fund_request(): void
    {
        $this->actingAs($this->owner);

        $this->post(route('shared.fund-requests.store', $this->book), [
            'target_user_id' => $this->member->id,
            'amount'         => 50000,
            'description'    => 'Iuran jajan',
        ]);

        $fundRequest = SharedBookFundRequest::latest()->first();

        $this->actingAs($this->member);

        $response = $this->post(route('shared.fund-requests.reject', [$this->book, $fundRequest]));
        $response->assertRedirect();

        $this->assertEquals('rejected', $fundRequest->fresh()->status);
        // Saldo kas bersama dan saldo member tidak berubah
        $this->assertEquals(500000, (float) $this->sharedAsset->fresh()->balance);
        $this->assertEquals(800000, (float) $this->memberPersonalAsset->fresh()->balance);
    }
}
