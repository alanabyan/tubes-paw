<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SalesPeriod;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data grafik penjualan untuk dashboard owner (PRD O2).
 *
 * Penjualan = pesanan berstatus OrderStatus::sold(), dikelompokkan menurut
 * waktu lunas (payments.paid_at) dalam zona waktu aplikasi (WIB). Omzet hanya
 * harga barang (order_items.subtotal); ongkir tidak dihitung karena diteruskan
 * ke Lalamove.
 */
class SalesReport
{
    /**
     * Bila $bucketCount kosong, jumlah kelompok mengikuti periode (mis. 30 hari).
     *
     * @return array{
     *     period: SalesPeriod,
     *     from: Carbon,
     *     buckets: list<array{label: string, start: string, revenue: int, kg: float, orders: int}>,
     *     products: list<array{id: int, name: string, revenue: int, kg: float}>,
     *     totals: array{revenue: int, kg: float, orders: int}
     * }
     */
    public function build(SalesPeriod $period, ?Product $product = null, ?int $bucketCount = null): array
    {
        $now = now()->timezone(config('app.timezone'));
        $bucketCount ??= $period->bucketCount();

        $starts = collect([$period->bucketStart($now)]);
        while ($starts->count() < $bucketCount) {
            $starts->prepend($period->previousBucket($starts->first()));
        }
        $from = $starts->first();

        $rows = $this->soldItems($from, $product);

        $buckets = $starts->map(function (Carbon $start) use ($period, $rows): array {
            $inBucket = $rows->filter(fn (array $row): bool => $period->bucketStart($row['paid_at'])->equalTo($start));

            return [
                'label' => $period->bucketLabel($start),
                'start' => $start->toDateString(),
                'revenue' => (int) $inBucket->sum('subtotal'),
                'kg' => (float) $inBucket->sum('qty_kg'),
                'orders' => $inBucket->pluck('order_id')->unique()->count(),
            ];
        })->values()->all();

        $products = $rows->groupBy('product_id')
            ->map(fn (Collection $items, int $productId): array => [
                'id' => $productId,
                'name' => $items->first()['product_name'],
                'revenue' => (int) $items->sum('subtotal'),
                'kg' => (float) $items->sum('qty_kg'),
            ])
            ->sortByDesc('kg')
            ->values()
            ->all();

        return [
            'period' => $period,
            'from' => $from,
            'buckets' => $buckets,
            'products' => $products,
            'totals' => [
                'revenue' => (int) $rows->sum('subtotal'),
                'kg' => (float) $rows->sum('qty_kg'),
                'orders' => $rows->pluck('order_id')->unique()->count(),
            ],
        ];
    }

    /**
     * @return Collection<int, array{order_id: int, product_id: int, product_name: string, qty_kg: float, subtotal: int, paid_at: Carbon}>
     */
    private function soldItems(Carbon $from, ?Product $product): Collection
    {
        $paidAt = 'select max(payments.paid_at) from payments where payments.order_id = orders.id and payments.status = ?';

        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('orders.status', OrderStatus::sold())
            ->when($product, fn ($query, Product $product) => $query->where('order_items.product_id', $product->id))
            ->whereRaw("({$paidAt}) >= ?", [PaymentStatus::Paid->value, $from->toDateTimeString()])
            ->select(['order_items.order_id', 'order_items.product_id', 'order_items.qty_kg', 'order_items.subtotal', 'products.name as product_name'])
            ->selectRaw("({$paidAt}) as paid_at", [PaymentStatus::Paid->value])
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'order_id' => (int) $row->order_id,
                'product_id' => (int) $row->product_id,
                'product_name' => (string) $row->product_name,
                'qty_kg' => (float) $row->qty_kg,
                'subtotal' => (int) $row->subtotal,
                // Laravel menyimpan waktu dalam zona aplikasi, bukan UTC.
                'paid_at' => Carbon::parse($row->paid_at, config('app.timezone')),
            ]);
    }
}
