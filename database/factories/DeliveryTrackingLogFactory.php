<?php

namespace Database\Factories;

use App\Models\Delivery;
use App\Models\DeliveryTrackingLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryTrackingLog>
 */
class DeliveryTrackingLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'delivery_id' => Delivery::factory(),
            'status' => 'ON_GOING',
            'lat' => fake()->latitude(-6.35, -6.10),
            'lng' => fake()->longitude(106.70, 106.95),
            'raw_payload' => ['eventType' => 'ORDER_STATUS_CHANGED'],
            'logged_at' => now(),
        ];
    }
}
