<?php

namespace App\Actions;

use App\Enums\RestockStatus;
use App\Enums\StockAlertStatus;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\RestockRequestedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Admin mengajukan restok (PRD A3, Alur 3 langkah 2).
 *
 * Satu produk hanya boleh punya satu pengajuan yang masih berjalan
 * (pending atau approved) supaya barang tidak dipesan dua kali. Pengajuan
 * dihubungkan ke alert stok menipis yang masih aktif, lalu owner diberi tahu.
 */
class SubmitRestockRequest
{
    /**
     * @throws ValidationException
     */
    public function handle(Product $product, Supplier $supplier, float $requestedKg, User $requestedBy): RestockRequest
    {
        return DB::transaction(function () use ($product, $supplier, $requestedKg, $requestedBy): RestockRequest {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            $hasRunningRequest = $product->restockRequests()
                ->whereIn('status', [RestockStatus::Pending, RestockStatus::Approved])
                ->exists();

            if ($hasRunningRequest) {
                throw ValidationException::withMessages([
                    'product_id' => "Masih ada pengajuan restok {$product->name} yang belum selesai.",
                ]);
            }

            $restock = $product->restockRequests()->create([
                'supplier_id' => $supplier->id,
                'requested_kg' => $requestedKg,
                'status' => RestockStatus::Pending,
                'requested_by' => $requestedBy->id,
            ]);

            $product->stockAlerts()
                ->where('status', StockAlertStatus::Open)
                ->whereNull('restock_request_id')
                ->update(['restock_request_id' => $restock->id]);

            DB::afterCommit(function () use ($restock): void {
                Notification::send(User::query()->owners()->get(), new RestockRequestedNotification($restock));
            });

            return $restock;
        });
    }
}
