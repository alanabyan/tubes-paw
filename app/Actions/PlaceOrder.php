<?php

namespace App\Actions;

use App\Enums\DeliveryStatus;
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
 * Untuk pesanan antar, ongkir ikut ditagih dan baris deliveries dibuat.
 */
class PlaceOrder
{
    /**
     * @param  array{customer_name: string, phone: string, email: string}  $customer
     * @param  array<int, int>  $items  product_id => qty_kg
     * @param  int|null  $expectedTotal  Total yang dilihat pelanggan di halaman checkout; bila berbeda, pesanan ditolak.
     * @param  array{address: string, lat: float, lng: float, service_type: string, fee: int}|null  $delivery  Wajib untuk pesanan antar.
     *
     * @throws ValidationException
     */
    public function handle(array $customer, DeliveryType $deliveryType, array $items, ?int $expectedTotal = null, ?array $delivery = null): Order
    {
        if ($items === []) {
            throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
        }

        if ($deliveryType === DeliveryType::Delivery && $delivery === null) {
            throw ValidationException::withMessages(['delivery' => 'Titik antar dan ongkir belum ditentukan.']);
        }

        return DB::transaction(function () use ($customer, $deliveryType, $items, $expectedTotal, $delivery): Order {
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
            // PRD Aturan 13: total = subtotal + ongkir; ambil di tempat ongkirnya 0.
            $deliveryFee = $deliveryType === DeliveryType::Delivery ? $delivery['fee'] : 0;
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

            if ($deliveryType === DeliveryType::Delivery) {
                // Baris pengiriman dibuat sekarang, kurir baru dipesan admin setelah lunas (Alur 2).
                $order->delivery()->create([
                    'dropoff_address' => $delivery['address'],
                    'dropoff_lat' => $delivery['lat'],
                    'dropoff_lng' => $delivery['lng'],
                    'service_type' => $delivery['service_type'],
                    'status' => DeliveryStatus::NotBooked,
                ]);
            }

            return $order;
        });
    }
}
