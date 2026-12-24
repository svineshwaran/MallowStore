<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $sellingPrice = fake()->randomFloat(2, 100, 5000);
        $purchasePrice = round($sellingPrice * fake()->randomFloat(2, 0.55, 0.85), 2);
        $openingStock = fake()->numberBetween(5, 100);

        return [
            'name' => ucwords(fake()->words(2, true)),
            'code' => fake()->unique()->bothify('PRD-####'),
            'purchase_price' => $purchasePrice,
            'unit_price' => $sellingPrice,
            'tax_percentage' => fake()->randomElement([0, 5, 12, 18, 28]),
            'opening_stock' => $openingStock,
            'stock_on_hand' => $openingStock,
            'low_stock_threshold' => 10,
            'unit_of_measure' => fake()->randomElement(['pcs', 'box', 'pack', 'kg', 'ltr']),
            'is_active' => true,
        ];
    }
}
