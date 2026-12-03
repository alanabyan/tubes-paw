<?php

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->delivery(),
            'dropoff_address' => fake()->address(),
            'dropoff_lat' => fake()->latitude(-6.35, -6.10),
            'dropoff_lng' => fake()->longitude(106.70, 106.95),
            'service_type' => 'VAN',
            'status' => DeliveryStatus::NotBooked,
        ];
    }
}
