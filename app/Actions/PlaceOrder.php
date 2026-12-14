<?php

namespace App\Actions;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membuat pesanan tamu dari isi keranjang (PRD Alur 1 langkah 4, Alur 2c, Aturan 18).
 *
 * Baris produk dikunci dengan lockForUpdate, lalu stok tersedia (stok fisik
 * dikurangi reservasi) dicek ulang di dalam transaksi yang sama. Checkout lain
 * untuk produk yang sama harus menunggu sampai transaksi ini selesai, sehingga
 * dua checkout bersamaan tidak bisa sama-sama lolos. Harga disalin ke
 * order_items supaya perubahan harga berikutnya tidak memengaruhi pesanan ini.
 */
class PlaceOrder
{
    /**
     * @param  array{customer_name: string, phone: string, email: string}  $customer
     * @param  array<int, int>  $items  product_id => qty_kg
     * @param  int|null  $expectedTotal  Total yang dilihat pelanggan di halaman checkout; bila berbeda, pesanan ditolak.
     *
     * @throws ValidationException
     */
    public function handle(array $customer, DeliveryType $deliveryType, array $items, ?int $expectedTotal = null): Order
    {
        if ($items === []) {
            throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
        }

        return DB::transaction(function () use ($customer, $deliveryType, $items, $expectedTotal): Order {
            $productIds = array_keys($items);

            // Kunci dulu baris produk (urut id supaya tidak deadlock), baru hitung reservasi.
            Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->get();

            $products = Product::query()
                ->active()
                ->withReservedKg()
                ->whereKey($productIds)
                ->orderBy('name')
                ->get();

            $problems = $products
                ->map(fn (Product $product): ?string => $product->orderQuantityProblem($items[$product->id]))
                ->filter();

            if ($products->count() !== count($productIds)) {
                $problems->prepend('Ada produk di keranjang yang sudah tidak dijual.');
            }

            if ($problems->isNotEmpty()) {
                throw ValidationException::withMessages(['cart' => $problems->values()->all()]);
            }

            $lines = $products->map(fn (Product $product): array => [
                'product_id' => $product->id,
                'qty_kg' => $items[$product->id],
                'price_per_kg' => $product->price_per_kg,
                'subtotal' => $product->price_per_kg * $items[$product->id],
            ]);

            $subtotal = (int) $lines->sum('subtotal');
            $deliveryFee = 0;
            $total = $subtotal + $deliveryFee;

            if ($expectedTotal !== null && $expectedTotal !== $total) {
                throw ValidationException::withMessages([
                    'cart' => 'Harga atau ongkir berubah sejak halaman ini dibuka. Periksa lagi totalnya sebelum membuat pesanan.',
                ]);
            }

            $order = Order::create([
                'code' => Order::generateCode(),
                'customer_name' => $customer['customer_name'],
                'phone' => $customer['phone'],
                'email' => $customer['email'],
                'delivery_type' => $deliveryType,
                'status' => OrderStatus::PendingPayment,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $total,
                'expires_at' => now()->addHours(Order::PAYMENT_WINDOW_HOURS),
            ]);

            $order->items()->createMany($lines->all());

            return $order;
        });
    }
}
