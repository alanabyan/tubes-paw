<?php

namespace App\Actions;

use App\Enums\RestockStatus;
use App\Enums\StockMovementType;
use App\Models\RestockRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin mencatat barang restok yang datang (PRD A4, Alur 3 langkah 4).
 *
 * Hanya pengajuan yang sudah disetujui owner. Jumlah yang datang boleh berbeda
 * dari yang diajukan; stok bertambah sebesar yang benar-benar diterima lewat
 * ApplyStockMovement, yang juga menutup alert bila stok sudah di atas batas.
 */
class ReceiveRestock
{
    public function __construct(private ApplyStockMovement $applyStockMovement) {}

    /**
     * @throws ValidationException
     */
    public function handle(RestockRequest $restock, float $receivedKg, User $receivedBy): RestockRequest
    {
        return DB::transaction(function () use ($restock, $receivedKg, $receivedBy): RestockRequest {
            $restock = RestockRequest::query()->with(['product', 'supplier'])->lockForUpdate()->findOrFail($restock->id);

            if ($restock->status !== RestockStatus::Approved) {
                throw ValidationException::withMessages([
                    'received_kg' => $restock->status === RestockStatus::Received
                        ? 'Barang untuk pengajuan ini sudah dicatat diterima.'
                        : 'Hanya pengajuan yang sudah disetujui owner yang bisa dicatat penerimaannya.',
                ]);
            }

            $restock->update([
                'status' => RestockStatus::Received,
                'received_kg' => $receivedKg,
            ]);

            $this->applyStockMovement->handle(
                $restock->product,
                $receivedKg,
                StockMovementType::Restock,
                $receivedBy,
                "Restok #{$restock->id} dari {$restock->supplier->name}",
            );

            return $restock;
        });
    }
}
