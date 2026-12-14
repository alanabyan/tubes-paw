<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\VirtualAccountBank;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Midtrans;
use App\Services\MidtransException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Membuat Virtual Account Midtrans untuk pesanan yang menunggu pembayaran (PRD Alur 1 langkah 5).
 *
 * Satu pesanan hanya punya satu VA aktif. Bila VA sebelumnya gagal dibuat,
 * pelanggan bisa mencoba lagi; tiap percobaan memakai midtrans_order_id baru
 * (kode pesanan + nomor urut) karena Midtrans menolak order_id yang sama.
 */
class CreateVirtualAccount
{
    /**
     * VA tidak dibuat bila sisa waktu bayar kurang dari ini (menit).
     */
    public const MINIMUM_MINUTES_LEFT = 10;

    public function __construct(private Midtrans $midtrans) {}

    /**
     * @throws ValidationException
     */
    public function handle(Order $order, VirtualAccountBank $bank): Payment
    {
        $payment = $this->charge($order, $bank);

        // Dilempar setelah commit supaya baris gagal tetap tersimpan dan
        // midtrans_order_id-nya tidak dipakai ulang.
        if ($payment->status === PaymentStatus::Failed) {
            throw ValidationException::withMessages([
                'bank' => 'Virtual Account gagal dibuat. Pesanan Anda tetap tersimpan, silakan coba lagi beberapa saat.',
            ]);
        }

        return $payment;
    }

    private function charge(Order $order, VirtualAccountBank $bank): Payment
    {
        return DB::transaction(function () use ($order, $bank): Payment {
            // Kunci pesanan supaya dua klik bersamaan tidak membuat dua VA.
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($activePayment = $order->activePayment()->first()) {
                return $activePayment;
            }

            if ($order->status !== OrderStatus::PendingPayment
                || $order->expires_at->lt(now()->addMinutes(self::MINIMUM_MINUTES_LEFT))) {
                throw ValidationException::withMessages([
                    'bank' => 'Pesanan ini sudah tidak bisa dibayar. Silakan buat pesanan baru.',
                ]);
            }

            $midtransOrderId = $order->code.'-'.($order->payments()->count() + 1);

            try {
                $charge = $this->midtrans->chargeVirtualAccount(
                    $midtransOrderId,
                    $order->total,
                    $bank,
                    $order->only(['customer_name', 'email', 'phone']),
                    $order->expires_at,
                );
            } catch (MidtransException $exception) {
                Log::error('Gagal membuat VA Midtrans', [
                    'order' => $order->code,
                    'midtrans_order_id' => $midtransOrderId,
                    'error' => $exception->getMessage(),
                ]);

                return $order->payments()->create([
                    'midtrans_order_id' => $midtransOrderId,
                    'bank' => $bank,
                    'status' => PaymentStatus::Failed,
                ]);
            }

            return $order->payments()->create([
                'midtrans_order_id' => $midtransOrderId,
                'bank' => $bank,
                'va_number' => $charge['va_number'],
                'status' => PaymentStatus::Pending,
                'expires_at' => $charge['expires_at'],
            ]);
        });
    }
}
