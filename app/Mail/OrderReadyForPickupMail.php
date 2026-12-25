<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email ke pelanggan bahwa barangnya sudah bisa diambil di gudang (PRD Alur 2b langkah 2).
 */
class OrderReadyForPickupMail extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pesanan {$this->order->code} siap diambil");
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.order-ready',
            text: 'mail.order-ready-text',
            with: [
                'warehouseAddress' => config('services.warehouse.address'),
                'orderUrl' => route('orders.track', ['kode' => $this->order->code]),
            ],
        );
    }
}
