<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_product_with_opening_stock_movement(): void
    {
        $category = ProductCategory::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
        ]);

        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'USB Mouse',
            'code' => 'MOU-001',
            'purchase_price' => 250.00,
            'unit_price' => 499.00,
            'tax_percentage' => 18,
            'opening_stock' => 20,
            'low_stock_threshold' => 5,
            'unit_of_measure' => 'pcs',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'MOU-001')
            ->assertJsonPath('data.stock_on_hand', 20);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $response->json('data.id'),
            'type' => 'opening',
            'quantity_change' => 20,
            'stock_after' => 20,
        ]);
    }

    public function test_rejects_duplicate_product_code_and_invalid_values(): void
    {
        Product::factory()->create(['code' => 'DUP-01']);

        $this->postJson('/api/products', [
            'name' => 'Duplicate Item',
            'code' => 'DUP-01',
            'unit_price' => -10,
            'tax_percentage' => 150,
            'stock_on_hand' => -5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['code', 'unit_price', 'tax_percentage', 'stock_on_hand']);
    }

    public function test_can_update_product_and_record_stock_diff(): void
    {
        $product = Product::factory()->create([
            'stock_on_hand' => 10,
            'unit_price' => 100.00,
        ]);

        $this->putJson("/api/products/{$product->id}", [
            'name' => 'Updated Name',
            'unit_price' => 120.00,
            'stock_on_hand' => 15,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.stock_on_hand', 15);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'adjustment_in',
            'quantity_change' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
        ]);
    }

    public function test_low_stock_endpoint_respects_configurable_threshold(): void
    {
        Product::factory()->create(['code' => 'LOW-1', 'stock_on_hand' => 4]);
        Product::factory()->create(['code' => 'OK-1', 'stock_on_hand' => 15]);

        $response = $this->getJson('/api/inventory/low-stock?threshold=10');

        $response->assertOk()
            ->assertJsonPath('threshold', 10)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.code', 'LOW-1');
    }
}
