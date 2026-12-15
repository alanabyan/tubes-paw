<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\StockAlertStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard admin: pesanan yang menunggu tindakan, alert stok menipis yang
     * masih aktif, dan ringkasan stok semua produk.
     */
    public function __invoke(): View
    {
        $countOrders = fn (OrderStatus $status, ?DeliveryType $type = null): int => Order::query()
            ->where('status', $status)
            ->when($type, fn ($query) => $query->where('delivery_type', $type))
            ->count();

        return view('admin.dashboard', [
            'orderTasks' => array_filter([
                ['label' => 'Siapkan untuk diambil', 'count' => $countOrders(OrderStatus::Paid, DeliveryType::Pickup), 'filters' => ['status' => OrderStatus::Paid->value, 'tipe' => DeliveryType::Pickup->value]],
                ['label' => 'Menunggu diambil pelanggan', 'count' => $countOrders(OrderStatus::ReadyForPickup), 'filters' => ['status' => OrderStatus::ReadyForPickup->value]],
                ['label' => 'Perlu dipesankan kurir', 'count' => $countOrders(OrderStatus::Paid, DeliveryType::Delivery), 'filters' => ['status' => OrderStatus::Paid->value, 'tipe' => DeliveryType::Delivery->value]],
                ['label' => 'Perlu pengembalian dana', 'count' => $countOrders(OrderStatus::NeedsRefund), 'filters' => ['status' => OrderStatus::NeedsRefund->value]],
            ], fn (array $task): bool => $task['count'] > 0),
            'openAlerts' => StockAlert::query()
                ->with('product')
                ->where('status', StockAlertStatus::Open)
                ->oldest()
                ->get(),
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }
}
