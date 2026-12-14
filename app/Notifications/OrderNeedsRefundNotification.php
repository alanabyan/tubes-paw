<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Pesanan sudah dibayar tetapi tidak bisa diproses dan perlu pengembalian dana manual (PRD Aturan 19).
 */
class OrderNeedsRefundNotification extends Notification
{
    public function __construct(public Order $order, public string $reason) {}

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
        return [
            'title' => "Pesanan {$this->order->code} perlu pengembalian dana",
            'message' => sprintf(
                '%s Hubungi %s (%s) untuk mengembalikan %s.',
                $this->reason,
                $this->order->customer_name,
                $this->order->phone,
                Number::currency($this->order->total, in: 'IDR', locale: 'id', precision: 0),
            ),
            'level' => 'danger',
            'route' => 'admin.orders.show',
            'route_params' => [$this->order->code],
            'order_id' => $this->order->id,
        ];
    }
}
