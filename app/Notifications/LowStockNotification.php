<?php

namespace App\Notifications;

use App\Models\StockAlert;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Stok produk turun ke batas minimum (PRD A7, S2, Alur 3 langkah 1).
 *
 * Disimpan di tabel notifications (ikon lonceng di panel). Email belum dipakai.
 */
class LowStockNotification extends Notification
{
    public function __construct(public StockAlert $alert) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Bentuk data sama untuk semua notifikasi panel: title, message, level, route, route_params.
     *
     * @return array{title: string, message: string, level: string, route: string, route_params: array<int, int>, product_id: int, stock_alert_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $product = $this->alert->product;

        return [
            'title' => "Stok {$product->name} menipis",
            'message' => sprintf(
                'Sisa %s kg, batas minimum %s kg. Segera ajukan restok.',
                Number::format((float) $this->alert->stock_kg, maxPrecision: 2, locale: 'id'),
                Number::format((float) $this->alert->min_stock_kg, maxPrecision: 2, locale: 'id'),
            ),
            'level' => 'warning',
            'route' => 'admin.products.edit',
            'route_params' => [$product->id],
            'product_id' => $product->id,
            'stock_alert_id' => $this->alert->id,
        ];
    }
}
