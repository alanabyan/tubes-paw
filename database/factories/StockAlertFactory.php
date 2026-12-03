<?php

namespace Database\Factories;

use App\Enums\StockAlertStatus;
use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockAlert>
 */
class StockAlertFactory extends Factory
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
            'stock_kg' => 80,
            'min_stock_kg' => 100,
            'status' => StockAlertStatus::Open,
            'restock_request_id' => null,
        ];
    }
}
