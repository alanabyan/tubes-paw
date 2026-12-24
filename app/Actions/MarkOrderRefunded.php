<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin mencatat dana pesanan sudah dikembalikan secara manual (PRD Aturan 19).
 *
 * Hanya mencatat (needs_refund → refunded); uangnya dikembalikan admin lewat dashboard Midtrans.
 */
class MarkOrderRefunded
{
    /**
     * @throws ValidationException
     */
    public function handle(Order $order, User $admin): Order
    {
        return DB::transaction(function () use ($order, $admin): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::NeedsRefund) {
                throw ValidationException::withMessages([
                    'order' => 'Hanya pesanan yang perlu pengembalian dana yang bisa ditandai sudah dikembalikan.',
                ]);
            }

            $order->update(['status' => OrderStatus::Refunded, 'handled_by' => $admin->id]);

            return $order;
        });
    }
}
