<?php

namespace Database\Seeders;

use App\Actions\ApplyStockMovement;
use App\Enums\CoffeeType;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Produk contoh beserta stok awal dan harga awal.
     *
     * Stok awal dicatat sebagai mutasi `adjustment` dan harga awal dicatat di
     * product_prices, supaya data seed mengikuti PRD Aturan 2 dan 4.
     */
    public function run(): void
    {
        $admin = User::where('role', UserRole::Admin)->firstOrFail();

        $products = [
            ['name' => 'Arabika Gayo Full Wash', 'image_path' => 'images/produk/gayo.png', 'type' => CoffeeType::Arabika, 'origin' => 'Aceh Tengah, Aceh', 'price_per_kg' => 165_000, 'stock_kg' => 1200, 'min_stock_kg' => 200],
            ['name' => 'Arabika Toraja Sapan', 'image_path' => 'images/produk/toraja.png', 'type' => CoffeeType::Arabika, 'origin' => 'Toraja Utara, Sulawesi Selatan', 'price_per_kg' => 175_000, 'stock_kg' => 800, 'min_stock_kg' => 150],
            ['name' => 'Arabika Kintamani Natural', 'image_path' => 'images/produk/kintamani.png', 'type' => CoffeeType::Arabika, 'origin' => 'Bangli, Bali', 'price_per_kg' => 158_000, 'stock_kg' => 600, 'min_stock_kg' => 150],
            ['name' => 'Arabika Flores Bajawa', 'image_path' => 'images/produk/flores-bajawa.png', 'type' => CoffeeType::Arabika, 'origin' => 'Ngada, NTT', 'price_per_kg' => 160_000, 'stock_kg' => 120, 'min_stock_kg' => 150],
            ['name' => 'Robusta Dampit', 'image_path' => 'images/produk/dampit.png', 'type' => CoffeeType::Robusta, 'origin' => 'Kabupaten Malang, Jawa Timur', 'price_per_kg' => 78_000, 'stock_kg' => 2000, 'min_stock_kg' => 300],
            ['name' => 'Robusta Temanggung', 'image_path' => 'images/produk/temanggung.png', 'type' => CoffeeType::Robusta, 'origin' => 'Temanggung, Jawa Tengah', 'price_per_kg' => 82_000, 'stock_kg' => 1500, 'min_stock_kg' => 300],
        ];

        foreach ($products as $data) {
            if (Product::where('name', $data['name'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($data, $admin): void {
                $product = Product::create([
                    'name' => $data['name'],
                    'type' => $data['type'],
                    'origin' => $data['origin'],
                    'image_path' => $data['image_path'] ?? null,
                    'min_stock_kg' => $data['min_stock_kg'],
                    'min_order_kg' => 50,
                    'price_per_kg' => $data['price_per_kg'],
                    'is_active' => true,
                ]);

                // Lewat ApplyStockMovement supaya mutasi tercatat dan alert stok menipis ikut dibuat.
                app(ApplyStockMovement::class)->handle($product, $data['stock_kg'], StockMovementType::Adjustment, $admin, 'Stok awal (seeder)');

                $product->prices()->create([
                    'price_per_kg' => $data['price_per_kg'],
                    'effective_from' => now(),
                    'changed_by' => $admin->id,
                ]);
            });
        }
    }
}
