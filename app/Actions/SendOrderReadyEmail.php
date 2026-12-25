<?php

namespace App\Actions;

use App\Mail\OrderReadyForPickupMail;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kabari pelanggan lewat email bahwa pesanannya siap diambil (PRD Alur 2b langkah 2).
 *
 * Dikirim langsung, bukan lewat antrean, karena di Vercel tidak ada queue worker.
 * Panggil setelah status tersimpan: gangguan email tidak boleh membatalkan perubahan status.
 */
class SendOrderReadyEmail
{
    /**
     * @return bool false bila email tidak sampai ke server email, sehingga pelanggan perlu dikabari manual
     */
    public function handle(Order $order): bool
    {
        try {
            Mail::to($order->email, $order->customer_name)->send(new OrderReadyForPickupMail($order->loadMissing('items.product')));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        // Mailer "log" hanya menulis ke file log, emailnya tidak pernah terkirim.
        return config('mail.default') !== 'log';
    }
}
