<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BalanceService;
use App\Services\DebtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Locks in the exact balance rules for piutang / hutang, because a silent
 * 100x or sign error here corrupts a user's real balances.
 */
class DebtBalanceRulesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        $user = User::factory()->create();
        $user->assets()->create([
            'name' => 'Cash', 'balance' => 1000000, 'type' => 'cash', 'display_order' => 1,
        ]);

        return $user->fresh();
    }

    /** @test */
    public function creating_a_receivable_decreases_the_asset_balance(): void
    {
        $user = $this->makeUser();
        $asset = $user->assets->first();

        $this->assertSame('1000000.00', $asset->balance);

        app(DebtService::class)->create($user, [
            'type' => 'piutang', 'name' => 'Budi', 'amount' => 500000,
            'date' => now()->toDateString(), 'asset_id' => $asset->id,
        ]);

        // 1,000,000 - 500,000 = 500,000
        $this->assertSame('500000.00', $asset->fresh()->balance);
    }

    /** @test */
    public function creating_a_payable_increases_the_asset_balance(): void
    {
        $user = $this->makeUser();
        $asset = $user->assets->first();

        app(DebtService::class)->create($user, [
            'type' => 'hutang', 'name' => 'Sari', 'amount' => 300000,
            'date' => now()->toDateString(), 'asset_id' => $asset->id,
        ]);

        // 1,000,000 + 300,000 = 1,300,000
        $this->assertSame('1300000.00', $asset->fresh()->balance);
    }

    /** @test */
    public function paying_a_receivable_increases_the_asset_balance(): void
    {
        $user = $this->makeUser();
        $asset = $user->assets->first();
        $svc = app(DebtService::class);

        $debt = $svc->create($user, [
            'type' => 'piutang', 'name' => 'Budi', 'amount' => 500000,
            'date' => now()->toDateString(), 'asset_id' => $asset->id,
        ]);

        // After creating: 500,000 left.
        $this->assertSame('500000.00', $asset->fresh()->balance);

        // Partial payment of 200,000 brings it back to 700,000.
        $svc->recordPayment($debt, 200000, now()->toDateString());
        $this->assertSame('700000.00', $asset->fresh()->balance);
        $this->assertSame('partial', $debt->fresh()->status);
        $this->assertSame(300000.0, $debt->fresh()->remaining());

        // Settling the rest returns to the original 1,000,000.
        $svc->recordPayment($debt->fresh(), 300000, now()->toDateString());
        $this->assertSame('1000000.00', $asset->fresh()->balance);
        $this->assertSame('paid', $debt->fresh()->status);
    }

    /** @test */
    public function paying_a_payable_decreases_the_asset_balance(): void
    {
        $user = $this->makeUser();
        $asset = $user->assets->first();
        $svc = app(DebtService::class);

        $debt = $svc->create($user, [
            'type' => 'hutang', 'name' => 'Sari', 'amount' => 300000,
            'date' => now()->toDateString(), 'asset_id' => $asset->id,
        ]);

        // After borrowing: 1,300,000.
        $this->assertSame('1300000.00', $asset->fresh()->balance);

        // Repaying 300,000 takes it back to the original 1,000,000.
        $svc->recordPayment($debt, 300000, now()->toDateString());
        $this->assertSame('1000000.00', $asset->fresh()->balance);
    }

    /** @test */
    public function cancelling_a_debt_restores_the_original_balance(): void
    {
        $user = $this->makeUser();
        $asset = $user->assets->first();
        $svc = app(DebtService::class);

        $debt = $svc->create($user, [
            'type' => 'piutang', 'name' => 'Budi', 'amount' => 500000,
            'date' => now()->toDateString(), 'asset_id' => $asset->id,
        ]);

        $svc->cancel($debt);

        $this->assertSame('1000000.00', $asset->fresh()->balance);
        $this->assertSame('cancelled', $debt->fresh()->status);
    }

    /** @test */
    public function deleting_a_partially_paid_debt_restores_the_original_balance(): void
    {
        $user = $this->makeUser();
        $asset = $user->assets->first();
        $svc = app(DebtService::class);

        $debt = $svc->create($user, [
            'type' => 'piutang', 'name' => 'Budi', 'amount' => 500000,
            'date' => now()->toDateString(), 'asset_id' => $asset->id,
        ]);

        $svc->recordPayment($debt, 200000, now()->toDateString());
        $this->assertSame('700000.00', $asset->fresh()->balance);

        // Net effect of the debt was -300,000, so deleting must undo exactly that.
        $svc->delete($debt);
        $this->assertSame('1000000.00', $asset->fresh()->balance);
    }

    /** @test */
    public function overpayment_is_rejected(): void
    {
        $user = $this->makeUser();
        $asset = $user->assets->first();
        $svc = app(DebtService::class);

        $debt = $svc->create($user, [
            'type' => 'piutang', 'name' => 'Budi', 'amount' => 500000,
            'date' => now()->toDateString(), 'asset_id' => $asset->id,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $svc->recordPayment($debt, 600000, now()->toDateString());
    }

    /** @test */
    public function cents_conversion_is_consistent_across_types(): void
    {
        // The 100x bug: toCents() used to skip scaling for int input.
        $this->assertSame(50000000, BalanceService::toCents(500000));
        $this->assertSame(50000000, BalanceService::toCents('500000'));
        $this->assertSame(50000000, BalanceService::toCents(500000.0));
        $this->assertSame('500000.00', BalanceService::fromCents(BalanceService::toCents(500000)));
    }
}
