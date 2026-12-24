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
use App\Services\PanelWorkCounts;
use App\Services\SalesReport;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Banyaknya hari di grafik penjualan dashboard admin (juga isi ekspor CSV).
     */
    public const SALES_DAYS = 7;

    /**
     * Banyaknya pesanan yang tampil per kelompok tugas; sisanya lewat halaman Pesanan.
     */
    private const ORDERS_PER_TASK = 3;

    /**
     * Pesanan yang menunggu admin selama ini (hari) ditonjolkan.
     */
    private const LONG_WAIT_DAYS = 2;

    /**
     * Batas skala takaran stok, dalam kelipatan stok minimum.
     */
    private const MAX_STOCK_SCALE = 8;

    /**
     * Dashboard admin: pesanan yang perlu dikerjakan per tugas, stok menipis,
     * takaran stok lainnya, dan penjualan 7 hari.
     */
    public function __invoke(SalesReport $salesReport): View
    {
        $orders = Order::query()
            ->waitingForAdmin()
            ->orWhere('status', OrderStatus::ReadyForPickup)
            ->with(['paidPayment', 'delivery'])
            ->oldest('id')
            ->get()
            ->sortBy(fn (Order $order): int => self::waitingSince($order)->getTimestamp())
            ->values();

        $openAlerts = StockAlert::query()
            ->with(['product.restockRequests' => fn ($query) => $query->whereIn('status', PanelWorkCounts::RUNNING_RESTOCK_STATUSES)->latest('id')])
            ->where('status', StockAlertStatus::Open)
            ->oldest()
            ->get()
            // Yang belum diajukan restok lebih dulu, lalu yang stoknya paling jauh di bawah batas.
            ->sortBy(fn (StockAlert $alert): array => [$alert->product->restockRequests->isNotEmpty(), self::stockRatio($alert->product) ?? INF])
            ->values();

        $otherProducts = Product::query()
            ->where('is_active', true)
            ->whereKeyNot($openAlerts->pluck('product_id')->all())
            ->get()
            ->sortBy(fn (Product $product): float => self::stockRatio($product) ?? INF)
            ->values();

        $sales = $salesReport->build(SalesPeriod::Daily, null, self::SALES_DAYS);

        return view('admin.dashboard', [
            'orderCount' => $orders->where('status', '!=', OrderStatus::ReadyForPickup)->count(),
            'orderTasks' => self::orderTasks($orders),
            'openAlerts' => $openAlerts,
            'alertsToRestock' => $openAlerts->filter(fn (StockAlert $alert): bool => $alert->product->restockRequests->isEmpty())->values(),
            'otherProducts' => $otherProducts,
            'waitingSince' => self::waitingSince(...),
            'longWaitDays' => self::LONG_WAIT_DAYS,
            'stockRatio' => self::stockRatio(...),
            'stockScale' => (int) min(self::MAX_STOCK_SCALE, max(2, ceil($otherProducts->max(self::stockRatio(...)) ?? 0))),
            'sales' => $sales,
            'salesMax' => max(1, ...array_column($sales['buckets'], 'revenue')),
        ]);
    }

    /**
     * Kelompokkan pesanan menurut tindakan yang ditunggu; kelompok kosong tidak ikut.
     *
     * @param  Collection<int, Order>  $orders
     * @return list<array{label: string, action: string, count: int, filters: array<string, string>, waitsForAdmin: bool, orders: Collection<int, Order>}>
     */
    private static function orderTasks(Collection $orders): array
    {
        $tasks = [
            // Pesanan berstatus "dikirim" di sini pasti yang kurirnya gagal (Order::waitingForAdmin).
            ['label' => 'Kurir batal, pesan ulang', 'action' => 'Pesan ulang kurir', 'status' => OrderStatus::Shipping, 'type' => null],
            ['label' => 'Perlu pengembalian dana', 'action' => 'Kembalikan dana', 'status' => OrderStatus::NeedsRefund, 'type' => null],
            ['label' => 'Pesan kurir', 'action' => 'Pesan kurir', 'status' => OrderStatus::Paid, 'type' => DeliveryType::Delivery],
            ['label' => 'Siapkan untuk diambil', 'action' => 'Siapkan barang', 'status' => OrderStatus::Paid, 'type' => DeliveryType::Pickup],
            ['label' => 'Menunggu diambil pelanggan', 'action' => 'Serahkan barang', 'status' => OrderStatus::ReadyForPickup, 'type' => null],
        ];

        $groups = [];

        foreach ($tasks as $task) {
            $matching = $orders
                ->where('status', $task['status'])
                ->when($task['type'], fn (Collection $orders) => $orders->where('delivery_type', $task['type']));

            if ($matching->isEmpty()) {
                continue;
            }

            // Halaman Pesanan belum bisa menyaring kurir yang gagal, jadi kelompok itu tampil utuh.
            $limit = $task['status'] === OrderStatus::Shipping ? $matching->count() : self::ORDERS_PER_TASK;

            $groups[] = [
                'label' => $task['label'],
                'action' => $task['action'],
                'count' => $matching->count(),
                'filters' => array_filter(['status' => $task['status']->value, 'tipe' => $task['type']?->value]),
                'waitsForAdmin' => $task['status'] !== OrderStatus::ReadyForPickup,
                'orders' => $matching->take($limit)->values(),
            ];
        }

        // Barang dan fotonya hanya dimuat untuk pesanan yang tampil, dalam satu kali jalan.
        Collection::make(array_merge(...array_map(fn (array $group): array => $group['orders']->all(), $groups)))
            ->load('items.product');

        return $groups;
    }

    /**
     * Sejak kapan pesanan menunggu: waktu lunas, atau waktu dibuat bila tidak tercatat.
     */
    private static function waitingSince(Order $order): CarbonInterface
    {
        return $order->paidPayment?->paid_at ?? $order->created_at;
    }

    /**
     * Stok sebagai kelipatan stok minimum, atau null bila produk tidak punya batas minimum.
     */
    private static function stockRatio(Product $product): ?float
    {
        return $product->min_stock_kg > 0 ? $product->stock_kg / $product->min_stock_kg : null;
    }
}
