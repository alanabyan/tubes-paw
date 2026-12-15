<?php

namespace App\Notifications;

use App\Models\Delivery;
use Illuminate\Notifications\Notification;

/**
 * Order Lalamove dibatalkan, ditolak driver, atau kedaluwarsa: admin perlu memesan ulang kurir.
 */
class CourierNeedsAttentionNotification extends Notification
{
    public function __construct(public Delivery $delivery) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, message: string, level: string, route: string, route_params: array<int, string>, order_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $order = $this->delivery->order;

        return [
            'title' => "Kurir pesanan {$order->code}: {$this->delivery->status->label()}",
            'message' => 'Order Lalamove tidak berjalan. Buka pesanan lalu pesan ulang kurir.',
            'level' => 'warning',
            'route' => 'admin.orders.show',
            'route_params' => [$order->code],
            'order_id' => $order->id,
        ];
    }
}
