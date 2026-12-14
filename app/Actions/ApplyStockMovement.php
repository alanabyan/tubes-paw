<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya jalan untuk mengubah products.stock_kg (PRD Aturan 4, 19).
 *
 * Mutasi dicatat di stock_movements (positif = masuk, negatif = keluar) dan
 * stock_kg diperbarui di transaksi yang sama, dengan baris produk dikunci.
 * Stok tidak pernah boleh menjadi negatif. Setelah stok berubah, alert stok
 * menipis diselaraskan (PRD Aturan 7).
 */
class ApplyStockMovement
{
    public function __construct(private SyncStockAlert $syncStockAlert) {}

    /**
     * @throws DomainException bila stok akan menjadi negatif.
     */
    public function handle(
        Product $product,
        float|int $qtyKg,
        StockMovementType $type,
        ?User $user = null,
        ?string $note = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $qtyKg, $type, $user, $note): StockMovement {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            $newStockKg = round((float) $product->stock_kg + $qtyKg, 2);

            if ($newStockKg < 0) {
                throw new DomainException("Stok {$product->name} tidak cukup untuk mutasi {$qtyKg} kg.");
            }

            $movement = $product->stockMovements()->create([
                'user_id' => $user?->id,
                'type' => $type,
                'qty_kg' => $qtyKg,
                'note' => $note,
            ]);

            $product->forceFill(['stock_kg' => $newStockKg])->save();

            $this->syncStockAlert->handle($product);

            return $movement;
        });
    }
}
