<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_profit_and_period_reports_use_purchase_price_not_revenue(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create();
        $product = Product::factory()->create([
            'purchase_price' => 600.00,
            'unit_price' => 1000.00,
            'tax_percentage' => 18.00,
            'stock_on_hand' => 20,
        ]);

        // Qty 2: Revenue ex-tax = 2000, Cost = 1200, Gross Profit = 800, Tax = 360, Grand Total = 2360
        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_method' => 'card',
            'payment_status' => 'paid',
        ])->assertCreated();

        $today = now()->toDateString();

        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.today_sales', '2360.00')
            ->assertJsonPath('data.total_invoices', 1)
            ->assertJsonPath('data.month_profit', '800.00');

        $this->getJson("/api/reports/daily?date={$today}")
            ->assertOk()
            ->assertJsonPath('data.summary.total_sales', '2360.00')
            ->assertJsonPath('data.summary.gross_profit', '800.00');

        $this->getJson("/api/reports/profit?from_date={$today}&to_date={$today}")
            ->assertOk()
            ->assertJsonPath('data.summary.revenue_ex_tax', '2000.00')
            ->assertJsonPath('data.summary.cost_of_goods', '1200.00')
            ->assertJsonPath('data.summary.gross_profit', '800.00')
            ->assertJsonPath('data.summary.profit_margin_percent', '40.00');

        $this->getJson('/api/reports/weekly')->assertOk();
        $this->getJson('/api/reports/monthly')->assertOk();
        $this->getJson('/api/reports/yearly')->assertOk();
        $this->getJson('/api/reports/stock')->assertOk();
        $this->getJson('/api/reports/purchase-vs-sales')->assertOk();
        $this->getJson('/api/reports/payments')->assertOk();
        $this->getJson('/api/reports/outstanding')->assertOk();

        $csv = $this->get('/api/reports/export/profit');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
    }
}
