<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email bahwa pembayaran sudah diterima, beserta langkah berikutnya sesuai cara pengambilan.
 */
class OrderPaidMail extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pembayaran pesanan {$this->order->code} diterima");
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.order-paid',
            text: 'mail.order-paid-text',
            with: ['orderUrl' => route('orders.track', ['kode' => $this->order->code])],
        );
    }
}
