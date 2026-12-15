<?php

namespace App\Actions;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin menandai pesanan ambil di tempat sudah disiapkan di gudang (PRD A10, Alur 2b langkah 2).
 *
 * Hanya pesanan ambil di tempat yang sudah lunas (paid → ready_for_pickup, Aturan 16).
 */
class MarkOrderReadyForPickup
{
    /**
     * @throws ValidationException
     */
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->delivery_type !== DeliveryType::Pickup || $order->status !== OrderStatus::Paid) {
                throw ValidationException::withMessages([
                    'order' => 'Hanya pesanan ambil di tempat yang sudah lunas yang bisa ditandai siap diambil.',
                ]);
            }

            $order->update(['status' => OrderStatus::ReadyForPickup]);

            return $order;
        });
    }
}
