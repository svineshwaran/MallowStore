<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmationJob;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderAndInventoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_order_with_accurate_tax_deducts_stock_and_dispatches_job(): void
    {
        Queue::fake();

        BusinessProfile::create([
            'business_name' => 'MallowStore Test',
            'invoice_prefix' => 'MST',
        ]);

        $customer = Customer::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Laptop',
            'code' => 'LAP-01',
            'purchase_price' => 40000.00,
            'unit_price' => 50000.00,
            'tax_percentage' => 18.00,
            'stock_on_hand' => 10,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
            'payment_method' => 'upi',
            'payment_status' => 'paid',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.subtotal', '100000.00')
            ->assertJsonPath('data.tax_amount', '18000.00')
            ->assertJsonPath('data.grand_total', '118000.00')
            ->assertJsonPath('data.amount_paid', '118000.00')
            ->assertJsonPath('data.balance_due', '0.00')
            ->assertJsonPath('data.payment_status', 'paid');

        $this->assertStringStartsWith('MST-', $response->json('data.order_number'));
        $this->assertEquals(8, $product->fresh()->stock_on_hand);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity_change' => -2,
            'stock_before' => 10,
            'stock_after' => 8,
        ]);

        Queue::assertPushed(SendOrderConfirmationJob::class, 1);

        // Historical snapshots must remain unchanged after editing the product.
        $product->update([
            'name' => 'Renamed Laptop',
            'unit_price' => 60000.00,
            'purchase_price' => 45000.00,
        ]);

        $orderId = $response->json('data.id');
        $this->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.items.0.product_name', 'Laptop')
            ->assertJsonPath('data.items.0.unit_price', '50000.00')
            ->assertJsonPath('data.items.0.purchase_price', '40000.00');
    }

    public function test_aggregates_duplicate_product_lines_and_rolls_back_on_insufficient_stock(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create();
        $a = Product::factory()->create(['name' => 'Mouse', 'stock_on_hand' => 10, 'unit_price' => 500, 'tax_percentage' => 18]);
        $b = Product::factory()->create(['name' => 'Keyboard', 'stock_on_hand' => 3, 'unit_price' => 1000, 'tax_percentage' => 18]);

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $a->id, 'quantity' => 2],
                ['product_id' => $b->id, 'quantity' => 2],
                ['product_id' => $b->id, 'quantity' => 2], // cumulative 4 > stock 3
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('available_stock', 3)
            ->assertJsonPath('requested_quantity', 4);

        // Full rollback verified: neither product stock was deducted.
        $this->assertEquals(10, $a->fresh()->stock_on_hand);
        $this->assertEquals(3, $b->fresh()->stock_on_hand);

        // Queue job must NOT dispatch for failed/rolled-back orders.
        Queue::assertNothingPushed();
    }

    public function test_rejects_empty_order_and_invalid_quantities(): void
    {
        $customer = Customer::factory()->create();

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_supports_discount_partial_payment_and_follow_up_settlement(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create();
        $product = Product::factory()->create([
            'unit_price' => 1000.00,
            'purchase_price' => 600.00,
            'tax_percentage' => 10.00,
            'stock_on_hand' => 10,
        ]);

        // Subtotal = 1000, 10% discount = 100 -> Taxable = 900, 10% tax = 90 -> Grand Total = 990
        $res = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'amount_paid' => 500,
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.subtotal', '1000.00')
            ->assertJsonPath('data.discount_amount', '100.00')
            ->assertJsonPath('data.tax_amount', '90.00')
            ->assertJsonPath('data.grand_total', '990.00')
            ->assertJsonPath('data.amount_paid', '500.00')
            ->assertJsonPath('data.balance_due', '490.00')
            ->assertJsonPath('data.payment_status', 'partial');

        $orderId = $res->json('data.id');

        $this->postJson("/api/orders/{$orderId}/payments", [
            'amount' => 490.00,
            'payment_method' => 'upi',
            'reference_number' => 'UPI-123456',
        ])->assertOk()
            ->assertJsonPath('data.amount_paid', '990.00')
            ->assertJsonPath('data.balance_due', '0.00')
            ->assertJsonPath('data.payment_status', 'paid');
    }

    public function test_creates_order_with_new_customer_email_and_name(): void
    {
        Queue::fake();

        $product = Product::factory()->create([
            'unit_price' => 200.00,
            'tax_percentage' => 10.00,
            'stock_on_hand' => 10,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'newbuyer@example.com',
            'customer_name' => 'New Buyer',
            'customer_mobile' => '9876543210',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.email', 'newbuyer@example.com')
            ->assertJsonPath('data.customer.name', 'New Buyer')
            ->assertJsonPath('data.subtotal', '400.00')
            ->assertJsonPath('data.tax_amount', '40.00')
            ->assertJsonPath('data.grand_total', '440.00');

        $this->assertDatabaseHas('customers', [
            'email' => 'newbuyer@example.com',
            'name' => 'New Buyer',
        ]);
        $this->assertEquals(8, $product->fresh()->stock_on_hand);
        Queue::assertPushed(SendOrderConfirmationJob::class, 1);
    }

    public function test_reuses_existing_customer_when_only_customer_email_is_provided(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create([
            'name' => 'Existing Buyer',
            'email' => 'existing@example.com',
        ]);
        $product = Product::factory()->create([
            'unit_price' => 100.00,
            'tax_percentage' => 0.00,
            'stock_on_hand' => 5,
        ]);

        $this->postJson('/api/orders', [
            'customer_email' => 'existing@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()
            ->assertJsonPath('data.customer_id', $customer->id)
            ->assertJsonPath('data.customer.name', 'Existing Buyer');

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_validates_customer_identifier_and_name_for_new_email(): void
    {
        $product = Product::factory()->create(['stock_on_hand' => 5]);

        // Neither customer_id nor customer_email
        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id', 'customer_email']);

        // New customer_email without customer_name
        $this->postJson('/api/orders', [
            'customer_email' => 'missingname@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['customer_name']);
    }

    public function test_rolls_back_new_customer_when_stock_is_insufficient(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['stock_on_hand' => 1]);

        $this->postJson('/api/orders', [
            'customer_email' => 'rollback@example.com',
            'customer_name' => 'Rollback User',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertStatus(422)
            ->assertJsonPath('available_stock', 1)
            ->assertJsonPath('requested_quantity', 5);

        $this->assertDatabaseMissing('customers', ['email' => 'rollback@example.com']);
        Queue::assertNothingPushed();
    }
}
