<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Midtrans;
use App\Services\MidtransException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Menutup VA aktif supaya pelanggan bisa memilih bank lain ("Ganti bank" di halaman pesanan).
 *
 * VA baru tetap memakai batas waktu pesanan yang sama, jadi bank hanya boleh
 * diganti selama sisa waktunya cukup untuk membuat VA baru. Bila Midtrans
 * menolak menutup VA (mis. VA baru saja dibayar), VA lama tetap berlaku.
 */
class CancelVirtualAccount
{
    public function __construct(private Midtrans $midtrans) {}

    /**
     * @throws ValidationException
     */
    public function handle(Order $order): ?Payment
    {
        return DB::transaction(function () use ($order): ?Payment {
            // Kunci pembayaran lalu pesanan, urutan yang sama dengan webhook Midtrans
            // (HandleMidtransNotification), supaya keduanya tidak saling menunggu.
            $payment = $order->activePayment()->lockForUpdate()->first();
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($payment === null || ! $order->isAwaitingPayment()) {
                return null;
            }

            if ($order->expires_at->lt(now()->addMinutes(CreateVirtualAccount::MINIMUM_MINUTES_LEFT))) {
                throw ValidationException::withMessages([
                    'bank' => sprintf(
                        'Sisa waktu bayar kurang dari %d menit, jadi bank tidak bisa diganti lagi. Selesaikan pembayaran dengan nomor VA ini.',
                        CreateVirtualAccount::MINIMUM_MINUTES_LEFT,
                    ),
                ]);
            }

            try {
                $this->midtrans->expireTransaction($payment->midtrans_order_id);
            } catch (MidtransException $exception) {
                Log::warning('Gagal membatalkan VA Midtrans', [
                    'order' => $order->code,
                    'midtrans_order_id' => $payment->midtrans_order_id,
                    'error' => $exception->getMessage(),
                ]);

                throw ValidationException::withMessages([
                    'bank' => 'Bank belum bisa diganti. Coba lagi beberapa saat, atau bayar dengan nomor VA ini.',
                ]);
            }

            $payment->update(['status' => PaymentStatus::Cancelled]);

            return $payment;
        });
    }
}
