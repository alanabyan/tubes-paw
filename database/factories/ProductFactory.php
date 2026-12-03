<?php

namespace Database\Factories;

use App\Enums\CoffeeType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Gayo', 'Toraja', 'Kintamani', 'Flores Bajawa', 'Temanggung', 'Dampit']).' '.fake()->randomElement(['Premium', 'Grade 1', 'Natural', 'Full Wash']),
            'type' => fake()->randomElement(CoffeeType::cases()),
            'origin' => fake()->randomElement(['Aceh', 'Sulawesi Selatan', 'Bali', 'NTT', 'Jawa Tengah', 'Jawa Timur']),
            'stock_kg' => fake()->numberBetween(200, 2000),
            'min_stock_kg' => 100,
            'min_order_kg' => 50,
            'price_per_kg' => fake()->numberBetween(80, 250) * 1000,
            'is_active' => true,
        ];
    }

    /**
     * Produk yang sudah dinonaktifkan admin.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
