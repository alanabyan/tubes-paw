<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\SalesPeriod;
use App\Enums\StockAlertStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockAlert;
use App\Services\SalesReport;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Banyaknya hari di grafik penjualan dashboard admin (juga isi ekspor CSV).
     */
    public const SALES_DAYS = 7;

    /**
     * Banyaknya pesanan di tabel "Perlu tindakan".
     */
    private const ACTION_ORDER_LIMIT = 5;

    /**
     * Dashboard admin: antrean pesanan, penjualan 7 hari, pesanan yang perlu
     * diurus, alert stok menipis yang masih aktif, dan stok semua produk.
     */
    public function __invoke(SalesReport $salesReport): View
    {
        $countOrders = fn (OrderStatus $status, ?DeliveryType $type = null): int => Order::query()
            ->where('status', $status)
            ->when($type, fn ($query) => $query->where('delivery_type', $type))
            ->count();

        $sales = $salesReport->build(SalesPeriod::Daily, null, self::SALES_DAYS);

        return view('admin.dashboard', [
            'orderTasks' => [
                ['label' => 'Siapkan untuk diambil', 'note' => 'Lunas, ambil di gudang', 'count' => $countOrders(OrderStatus::Paid, DeliveryType::Pickup), 'filters' => ['status' => OrderStatus::Paid->value, 'tipe' => DeliveryType::Pickup->value]],
                ['label' => 'Menunggu diambil pelanggan', 'note' => 'Sudah ditandai siap', 'count' => $countOrders(OrderStatus::ReadyForPickup), 'filters' => ['status' => OrderStatus::ReadyForPickup->value]],
                ['label' => 'Perlu dipesankan kurir', 'note' => 'Lunas, antar Lalamove', 'count' => $countOrders(OrderStatus::Paid, DeliveryType::Delivery), 'filters' => ['status' => OrderStatus::Paid->value, 'tipe' => DeliveryType::Delivery->value]],
                ['label' => 'Perlu pengembalian dana', 'note' => 'Hubungi pelanggan', 'count' => $countOrders(OrderStatus::NeedsRefund), 'filters' => ['status' => OrderStatus::NeedsRefund->value]],
            ],
            'sales' => $sales,
            'salesScaleMax' => self::niceCeiling(max(array_column($sales['buckets'], 'revenue'))),
            'actionOrders' => Order::query()
                ->with(['items', 'delivery'])
                ->whereIn('status', [OrderStatus::Paid, OrderStatus::ReadyForPickup, OrderStatus::NeedsRefund])
                ->oldest()
                ->limit(self::ACTION_ORDER_LIMIT)
                ->get(),
            'openAlerts' => StockAlert::query()
                ->with('product')
                ->where('status', StockAlertStatus::Open)
                ->oldest()
                ->get(),
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Batas atas sumbu grafik yang enak dibaca (1 sampai 10 kali kelipatan 10, bisa dibagi empat), minimal Rp1 juta.
     */
    private static function niceCeiling(int $value): int
    {
        $value = max($value, 1_000_000);
        $magnitude = 10 ** (int) floor(log10($value));

        foreach ([1, 2, 3, 4, 5, 6, 8, 10] as $step) {
            if ($step * $magnitude >= $value) {
                return $step * $magnitude;
            }
        }

        return 10 * $magnitude;
    }
}
