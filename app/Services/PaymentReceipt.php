<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Bukti bayar (struk) PDF untuk pesanan yang sudah lunas.
 *
 * Di Vercel hanya /tmp yang bisa ditulis, jadi cache font dompdf diarahkan
 * ke folder temp sistem, bukan storage/fonts.
 */
class PaymentReceipt
{
    public function download(Order $order): Response
    {
        abort_unless($order->hasPaymentReceipt(), 404);

        $order->loadMissing(['items.product', 'paidPayment', 'delivery']);

        $fontCache = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dompdf-fonts';

        if (! is_dir($fontCache)) {
            mkdir($fontCache, 0775, true);
        }

        return Pdf::loadView('receipts.payment', ['order' => $order, 'payment' => $order->paidPayment])
            ->setPaper('a5')
            ->setOption([
                'font_dir' => $fontCache,
                'font_cache' => $fontCache,
                'default_font' => 'DejaVu Sans',
                'is_remote_enabled' => false,
            ])
            ->download(self::filename($order));
    }

    public static function filename(Order $order): string
    {
        return "Bukti-Bayar-{$order->code}.pdf";
    }
}
