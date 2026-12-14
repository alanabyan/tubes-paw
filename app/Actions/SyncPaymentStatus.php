<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Midtrans;
use App\Services\MidtransException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Cek status cadangan: tanya langsung ke Midtrans bila webhook belum masuk.
 *
 * Dipanggil saat pelanggan membuka halaman pesanan yang masih menunggu
 * pembayaran. Berguna saat webhook terlambat/gagal, dan di localhost yang
 * tidak bisa dijangkau webhook Midtrans. Dibatasi sekali per pesanan tiap
 * SYNC_INTERVAL_SECONDS supaya tidak membanjiri API Midtrans.
 */
class SyncPaymentStatus
{
    public const SYNC_INTERVAL_SECONDS = 15;

    public function __construct(
        private Midtrans $midtrans,
        private HandleMidtransNotification $handleNotification,
    ) {}

    /**
     * @param  bool  $throttle  false untuk tugas terjadwal yang memang harus selalu bertanya ke Midtrans.
     */
    public function handle(Order $order, bool $throttle = true): void
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            return;
        }

        $pendingPayments = $order->payments()->where('status', PaymentStatus::Pending)->get();

        if ($pendingPayments->isEmpty()) {
            return;
        }

        $allowed = ! $throttle || RateLimiter::attempt(
            'midtrans-sync:'.$order->id,
            1,
            fn (): bool => true,
            self::SYNC_INTERVAL_SECONDS,
        );

        if (! $allowed) {
            return;
        }

        foreach ($pendingPayments as $payment) {
            try {
                $this->handleNotification->handle($this->midtrans->transactionStatus($payment->midtrans_order_id));
            } catch (MidtransException $exception) {
                Log::warning('Cek status Midtrans gagal', [
                    'midtrans_order_id' => $payment->midtrans_order_id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
