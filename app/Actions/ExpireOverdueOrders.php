<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Menandai expired pesanan yang lewat batas bayar tanpa notifikasi Midtrans (PRD S3, Alur 2c langkah 5).
 *
 * Cadangan bila webhook "expire" tidak pernah sampai. Reservasi stok sebenarnya
 * sudah lepas begitu expires_at lewat (Aturan 18); tugas ini merapikan status
 * supaya admin dan pelanggan melihat status yang benar. Sebelum menandai
 * expired, status VA ditanyakan dulu ke Midtrans supaya pesanan yang ternyata
 * sudah dibayar tidak ikut dibatalkan.
 */
class ExpireOverdueOrders
{
    public function __construct(private SyncPaymentStatus $syncPaymentStatus) {}

    /**
     * @return int Jumlah pesanan yang ditandai expired.
     */
    public function handle(): int
    {
        $expiredCount = 0;

        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($orders) use (&$expiredCount): void {
                foreach ($orders as $order) {
                    $this->syncPaymentStatus->handle($order, throttle: false);

                    if ($this->expire($order)) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }

    private function expire(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            // Sinkronisasi di atas bisa sudah menandainya expired (Midtrans menjawab "expire").
            if ($order->status === OrderStatus::Expired) {
                return true;
            }

            // Atau ternyata sudah lunas / statusnya sudah berubah.
            if ($order->status !== OrderStatus::PendingPayment || $order->expires_at->isFuture()) {
                return false;
            }

            $order->payments()
                ->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Expired]);

            $order->update(['status' => OrderStatus::Expired]);

            return true;
        });
    }
}
