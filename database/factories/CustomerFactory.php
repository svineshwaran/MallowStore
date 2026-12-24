<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mobile' => fake()->numerify('9#########'),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'state' => 'Tamil Nadu',
            'pincode' => fake()->numerify('6#####'),
            'gst_number' => null,
            'is_active' => true,
        ];
    }
}
