<?php

namespace Database\Factories;

use App\Enums\RestockStatus;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestockRequest>
 */
class RestockRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'supplier_id' => Supplier::factory(),
            'requested_kg' => fake()->numberBetween(5, 20) * 100,
            'status' => RestockStatus::Pending,
            'requested_by' => User::factory(),
            'approved_by' => null,
            'received_kg' => null,
        ];
    }
}
