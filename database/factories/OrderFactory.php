<?php

namespace Database\Factories;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'FK-'.Str::upper(Str::random(8)),
            'customer_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'delivery_type' => DeliveryType::Pickup,
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 5_000_000,
            'delivery_fee' => 0,
            'total' => 5_000_000,
            'expires_at' => now()->addHours(12),
        ];
    }

    /**
     * Pesanan yang sudah lunas.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Paid,
        ]);
    }

    /**
     * Pesanan bertipe antar Lalamove.
     */
    public function delivery(int $deliveryFee = 150_000): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_type' => DeliveryType::Delivery,
            'delivery_fee' => $deliveryFee,
            'total' => $attributes['subtotal'] + $deliveryFee,
        ]);
    }
}
