<?php

namespace App\Actions;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kirim email tentang sebuah pesanan ke pelanggannya.
 *
 * Dikirim langsung, bukan lewat antrean, karena di Vercel tidak ada queue worker.
 * Panggil setelah perubahan tersimpan: gangguan email tidak boleh membatalkan pesanan atau pembayaran.
 */
class SendOrderEmail
{
    /**
     * @return bool false bila email tidak sampai ke server email
     */
    public function handle(Order $order, Mailable $mail): bool
    {
        $order->loadMissing('items.product');

        try {
            Mail::to($order->email, $order->customer_name)->send($mail);
        } catch (Throwable $exception) {
            // Balasan server email bisa memuat alamat pelanggan; data pribadi tidak boleh masuk log.
            Log::error('Email pesanan gagal dikirim', [
                'order' => $order->code,
                'mail' => class_basename($mail),
                'error' => str_ireplace($order->email, '[email pelanggan]', $exception->getMessage()),
            ]);

            return false;
        }

        // Mailer "log" hanya menulis ke file log, emailnya tidak pernah terkirim.
        return config('mail.default') !== 'log';
    }
}
