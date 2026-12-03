<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Mengubah harga per kg produk dan mencatat riwayatnya (PRD Aturan 2, Alur 4).
 *
 * Harga lama ditutup (effective_to = sekarang), harga baru dicatat di
 * product_prices, lalu products.price_per_kg diperbarui, semuanya dalam satu
 * transaksi. Pesanan lama tidak terpengaruh karena harga sudah disalin ke
 * order_items.
 */
class UpdateProductPrice
{
    public function handle(Product $product, int $pricePerKg, ?User $changedBy): Product
    {
        return DB::transaction(function () use ($product, $pricePerKg, $changedBy): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            $hasCurrentPrice = $product->prices()->whereNull('effective_to')->exists();

            if ($hasCurrentPrice && $product->price_per_kg === $pricePerKg) {
                return $product;
            }

            $now = now();

            $product->prices()->whereNull('effective_to')->update(['effective_to' => $now]);

            $product->prices()->create([
                'price_per_kg' => $pricePerKg,
                'effective_from' => $now,
                'changed_by' => $changedBy?->id,
            ]);

            $product->update(['price_per_kg' => $pricePerKg]);

            return $product;
        });
    }
}
