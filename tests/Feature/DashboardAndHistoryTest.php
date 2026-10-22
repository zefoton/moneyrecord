<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Debt;
use App\Models\Transaction;
use App\Models\User;
use App\Support\SvgChart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_dashboard_renders_top_five_assets_and_recent_transactions(): void
    {
        // Create 7 assets with varying balances
        $assets = [];
        for ($i = 1; $i <= 7; $i++) {
            $assets[] = Asset::create([
                'user_id' => $this->user->id,
                'name'    => "Aset $i",
                'type'    => 'bank',
                'balance' => $i * 100000,
            ]);
        }

        // Create 8 transactions
        for ($i = 1; $i <= 8; $i++) {
            Transaction::create([
                'user_id'  => $this->user->id,
                'asset_id' => $assets[0]->id,
                'amount'   => $i * 25000,
                'type'     => Transaction::TYPE_EXPENSE,
                'date'     => now()->subDays($i)->toDateString(),
            ]);
        }

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Aset Keuangan Kamu');
        $response->assertSee('5 aset saldo teratas');
        $response->assertSee('Lihat Semua Aset');
        $response->assertSee('Transaksi Terbaru');
        $response->assertSee('5 transaksi terakhir');
        $response->assertSee('Lihat Semua Transaksi');

        // Check view data
        $this->assertCount(5, $response->viewData('topAset'));
        $this->assertCount(5, $response->viewData('transaksiTerbaru'));
    }

    public function test_dashboard_supports_independent_chart_parameters(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard', [
            'chart_flow' => 'line',
            'chart_cat'  => 'pie',
        ]));

        $response->assertOk();
        $response->assertSee('id="chart-type-select-dash-flow"', false);
        $response->assertSee('id="chart-type-select-dash-cat"', false);
    }

    public function test_history_pagination_and_per_page_filter(): void
    {
        $asset = Asset::create([
            'user_id' => $this->user->id,
            'name'    => 'Dompet Utama',
            'type'    => 'cash',
            'balance' => 1000000,
        ]);

        $cat = Category::create([
            'user_id' => $this->user->id,
            'name'    => 'Makan',
            'type'    => 'expense',
        ]);

        for ($i = 1; $i <= 15; $i++) {
            Transaction::create([
                'user_id'     => $this->user->id,
                'asset_id'    => $asset->id,
                'category_id' => $cat->id,
                'amount'      => 50000,
                'type'        => Transaction::TYPE_EXPENSE,
                'date'        => now()->subHours($i)->toDateString(),
            ]);
        }

        // Test per_page = 5
        $response = $this->actingAs($this->user)->get(route('history.index', [
            'per_page' => 5,
            'periode'  => 'month',
        ]));

        $response->assertOk();
        $response->assertSee('pagination-tabs');
        $response->assertSee('Halaman 1 dari 3');

        $rows = $response->viewData('rows');
        $this->assertEquals(5, $rows->perPage());
        $this->assertEquals(15, $rows->total());
        $this->assertEquals(3, $rows->lastPage());
    }

    public function test_svg_columns_scales_bar_width_for_two_data_points(): void
    {
        $data = [
            ['label' => 'Pemasukan', 'value' => 5000000],
            ['label' => 'Pengeluaran', 'value' => 2000000],
        ];

        $svg = SvgChart::columns($data);

        $this->assertStringContainsString('width="64"', $svg);
        $this->assertStringContainsString('Pemasukan', $svg);
        $this->assertStringContainsString('Pengeluaran', $svg);
    }

    public function test_ai_provider_gemini_defaults_and_endpoint(): void
    {
        $this->assertEquals('https://generativelanguage.googleapis.com/v1beta', AiProvider::Gemini->defaultBaseUrl());
        $this->assertEquals('gemini-3.1-flash-lite', AiProvider::Gemini->defaultModel());
        $this->assertFalse(AiProvider::Gemini->needsBaseUrl());

        $endpoint = AiProvider::Gemini->modelsEndpoint(null, 'test-key');
        $this->assertNotNull($endpoint);
        $this->assertStringContainsString('https://generativelanguage.googleapis.com/v1beta/models?key=test-key', $endpoint['url']);
    }

    public function test_dashboard_shows_collapsible_hutang_dan_piutang_and_budget(): void
    {
        $user = User::factory()->create();
        $asset = Asset::factory()->create(['user_id' => $user->id, 'balance' => 5000000, 'name' => 'Dompet']);

        Debt::factory()->create([
            'user_id' => $user->id,
            'asset_id' => $asset->id,
            'type' => Debt::TYPE_PIUTANG,
            'name' => 'Budi Santoso',
            'amount' => 150000,
            'paid_amount' => 0,
            'date' => now()->toDateString(),
            'status' => Debt::STATUS_UNPAID,
        ]);

        Debt::factory()->create([
            'user_id' => $user->id,
            'asset_id' => $asset->id,
            'type' => Debt::TYPE_HUTANG,
            'name' => 'Toko Komputer',
            'amount' => 300000,
            'paid_amount' => 0,
            'date' => now()->toDateString(),
            'status' => Debt::STATUS_UNPAID,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Hutang &amp; Piutang', false)
            ->assertSee('Target &amp; Batasan Anggaran', false)
            ->assertSee('Budi Santoso')
            ->assertSee('Toko Komputer');
    }
}
