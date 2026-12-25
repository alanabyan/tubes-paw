<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email setelah checkout: kode pesanan, total, dan batas waktu bayar, supaya pelanggan tanpa akun tidak kehilangan pesanannya.
 */
class OrderPlacedMail extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pesanan {$this->order->code} menunggu pembayaran");
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.order-placed',
            text: 'mail.order-placed-text',
            with: ['orderUrl' => route('orders.track', ['kode' => $this->order->code])],
        );
    }
}
