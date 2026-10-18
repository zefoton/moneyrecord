<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Balance invariants for income / expense / transfer, including the
 * "edit and delete invert the old effect" rule.
 */
class TransactionBalanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private array $assets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->assets = [
            'cash' => $this->user->assets()->create([
                'name' => 'Cash', 'balance' => 1000000, 'type' => 'cash', 'display_order' => 1,
            ]),
            'bank' => $this->user->assets()->create([
                'name' => 'Bank', 'balance' => 2000000, 'type' => 'bank', 'display_order' => 2,
            ]),
        ];
    }

    private function svc(): TransactionService
    {
        return app(TransactionService::class);
    }

    /** @test */
    public function income_increases_the_asset(): void
    {
        $this->svc()->create($this->user, [
            'type' => 'income', 'date' => now()->toDateString(), 'amount' => 500000,
            'asset_id' => $this->assets['cash']->id,
        ]);

        $this->assertSame('1500000.00', $this->assets['cash']->fresh()->balance);
    }

    /** @test */
    public function expense_decreases_the_asset(): void
    {
        $this->svc()->create($this->user, [
            'type' => 'expense', 'date' => now()->toDateString(), 'amount' => 250000,
            'asset_id' => $this->assets['cash']->id,
        ]);

        $this->assertSame('750000.00', $this->assets['cash']->fresh()->balance);
    }

    /** @test */
    public function transfer_moves_money_between_assets(): void
    {
        $this->svc()->create($this->user, [
            'type' => 'transfer', 'date' => now()->toDateString(), 'amount' => 400000,
            'asset_id' => $this->assets['bank']->id,
            'to_asset_id' => $this->assets['cash']->id,
        ]);

        $this->assertSame('1400000.00', $this->assets['cash']->fresh()->balance);
        $this->assertSame('1600000.00', $this->assets['bank']->fresh()->balance);
    }

    /** @test */
    public function editing_a_transaction_reverses_the_old_effect(): void
    {
        $svc = $this->svc();

        $trx = $svc->create($this->user, [
            'type' => 'expense', 'date' => now()->toDateString(), 'amount' => 200000,
            'asset_id' => $this->assets['cash']->id,
        ]);

        $this->assertSame('800000.00', $this->assets['cash']->fresh()->balance);

        // Change the amount: -200,000 is undone and -600,000 applied.
        $svc->update($trx, [
            'type' => 'expense', 'date' => now()->toDateString(), 'amount' => 600000,
            'asset_id' => $this->assets['cash']->id,
        ]);

        $this->assertSame('400000.00', $this->assets['cash']->fresh()->balance);
    }

    /** @test */
    public function moving_a_transaction_to_another_asset_moves_the_delta(): void
    {
        $svc = $this->svc();

        $trx = $svc->create($this->user, [
            'type' => 'expense', 'date' => now()->toDateString(), 'amount' => 300000,
            'asset_id' => $this->assets['cash']->id,
        ]);

        // Re-assign the same expense to the bank account.
        $svc->update($trx, [
            'type' => 'expense', 'date' => now()->toDateString(), 'amount' => 300000,
            'asset_id' => $this->assets['bank']->id,
        ]);

        $this->assertSame('1000000.00', $this->assets['cash']->fresh()->balance);
        $this->assertSame('1700000.00', $this->assets['bank']->fresh()->balance);
    }

    /** @test */
    public function deleting_a_transaction_restores_the_balance(): void
    {
        $svc = $this->svc();

        $trx = $svc->create($this->user, [
            'type' => 'expense', 'date' => now()->toDateString(), 'amount' => 750000,
            'asset_id' => $this->assets['cash']->id,
        ]);

        $this->assertSame('250000.00', $this->assets['cash']->fresh()->balance);

        $svc->delete($trx);
        $this->assertSame('1000000.00', $this->assets['cash']->fresh()->balance);
    }

    /** @test */
    public function deleting_a_transfer_restores_both_assets(): void
    {
        $svc = $this->svc();

        $trx = $svc->create($this->user, [
            'type' => 'transfer', 'date' => now()->toDateString(), 'amount' => 1000000,
            'asset_id' => $this->assets['bank']->id,
            'to_asset_id' => $this->assets['cash']->id,
        ]);

        $svc->delete($trx);

        $this->assertSame('1000000.00', $this->assets['cash']->fresh()->balance);
        $this->assertSame('2000000.00', $this->assets['bank']->fresh()->balance);
    }

    /** @test */
    public function a_transfer_to_the_same_asset_is_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->svc()->create($this->user, [
            'type' => 'transfer', 'date' => now()->toDateString(), 'amount' => 1000,
            'asset_id' => $this->assets['cash']->id,
            'to_asset_id' => $this->assets['cash']->id,
        ]);
    }

    /** @test */
    public function an_asset_from_another_account_is_rejected(): void
    {
        $intruder = User::factory()->create();
        $foreign = $intruder->assets()->create([
            'name' => 'Their cash', 'balance' => 100, 'type' => 'cash', 'display_order' => 1,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->svc()->create($this->user, [
            'type' => 'expense', 'date' => now()->toDateString(), 'amount' => 50,
            'asset_id' => $foreign->id,
        ]);
    }

    /** @test */
    public function a_batch_is_saved_together_and_each_row_moves_its_asset(): void
    {
        $this->svc()->createMany($this->user, [
            ['type' => 'expense', 'date' => now()->toDateString(), 'amount' => 100000,
                'asset_id' => $this->assets['cash']->id],
            ['type' => 'expense', 'date' => now()->toDateString(), 'amount' => 150000,
                'asset_id' => $this->assets['bank']->id],
            ['type' => 'income', 'date' => now()->toDateString(), 'amount' => 250000,
                'asset_id' => $this->assets['cash']->id],
        ]);

        // Cash: 1,000,000 - 100,000 + 250,000
        $this->assertSame('1150000.00', $this->assets['cash']->fresh()->balance);
        // Bank: 2,000,000 - 150,000
        $this->assertSame('1850000.00', $this->assets['bank']->fresh()->balance);
    }

    /** @test */
    public function an_invalid_row_rolls_back_the_whole_batch(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->svc()->createMany($this->user, [
            ['type' => 'expense', 'date' => now()->toDateString(), 'amount' => 100000,
                'asset_id' => $this->assets['cash']->id],
            // amount of zero is invalid and must abort the whole batch
            ['type' => 'expense', 'date' => now()->toDateString(), 'amount' => 0,
                'asset_id' => $this->assets['cash']->id],
        ]);
    }

    /** @test */
    public function batch_post_rows_only_is_accepted_without_top_level_fields(): void
    {
        $response = $this->actingAs($this->user)->post('/transaksi', [
            'rows' => [
                ['type' => 'expense', 'date' => now()->toDateString(), 'amount' => 100000,
                    'asset_id' => $this->assets['cash']->id],
                ['type' => 'income', 'date' => now()->toDateString(), 'amount' => 250000,
                    'asset_id' => $this->assets['cash']->id],
            ],
        ]);

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHasNoErrors();

        $this->assertSame(2, $this->user->transactions()->count());
        // Cash: 1,000,000 - 100,000 + 250,000
        $this->assertSame('1150000.00', $this->assets['cash']->fresh()->balance);
    }

    /** @test */
    public function batch_post_still_rejects_a_bad_row(): void
    {
        $response = $this->actingAs($this->user)->post('/transaksi', [
            'rows' => [
                ['type' => 'expense', 'date' => now()->toDateString(), 'amount' => 0,
                    'asset_id' => $this->assets['cash']->id],
            ],
        ]);

        $response->assertSessionHasErrors('rows.0.amount');
        $this->assertSame(0, $this->user->transactions()->count());
        $this->assertSame('1000000.00', $this->assets['cash']->fresh()->balance);
    }

    /** @test */
    public function batch_json_post_from_receipt_scan_returns_success_json_and_updates_balance(): void
    {
        $response = $this->actingAs($this->user)->postJson('/transaksi', [
            'rows' => [
                [
                    'type'        => 'expense',
                    'date'        => now()->toDateString(),
                    'amount'      => 35000,
                    'asset_id'    => $this->assets['cash']->id,
                    'description' => 'Kopi Susu',
                ],
                [
                    'type'        => 'expense',
                    'date'        => now()->toDateString(),
                    'amount'      => 15000,
                    'asset_id'    => $this->assets['cash']->id,
                    'description' => 'Roti Bakar',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'ok'      => true,
                'success' => true,
            ]);

        $this->assertSame(2, $this->user->transactions()->count());
        $this->assertSame('950000.00', $this->assets['cash']->fresh()->balance);
    }
}
