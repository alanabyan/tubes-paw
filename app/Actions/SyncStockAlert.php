<?php

namespace App\Actions;

use App\Enums\StockAlertStatus;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Menyelaraskan alert stok menipis dengan stok produk saat ini (PRD Aturan 7, S2, Alur 3).
 *
 * - Stok ≤ batas minimum dan belum ada alert aktif → buat alert + notifikasi ke semua admin.
 * - Stok masih menipis dan alert sudah ada → perbarui angka stok di alert, tanpa notifikasi ulang.
 * - Stok sudah di atas batas minimum → tutup alert aktif.
 *
 * Dipanggil setiap kali stok atau batas minimum berubah. Notifikasi baru
 * dikirim setelah transaksi berhasil di-commit.
 */
class SyncStockAlert
{
    public function handle(Product $product): ?StockAlert
    {
        return DB::transaction(function () use ($product): ?StockAlert {
            $openAlert = $product->stockAlerts()
                ->where('status', StockAlertStatus::Open)
                ->lockForUpdate()
                ->first();

            if (! $product->isLowStock()) {
                $openAlert?->update(['status' => StockAlertStatus::Closed]);

                return null;
            }

            if ($openAlert) {
                $openAlert->update([
                    'stock_kg' => $product->stock_kg,
                    'min_stock_kg' => $product->min_stock_kg,
                ]);

                return $openAlert;
            }

            $alert = $product->stockAlerts()->create([
                'stock_kg' => $product->stock_kg,
                'min_stock_kg' => $product->min_stock_kg,
                'status' => StockAlertStatus::Open,
            ]);

            DB::afterCommit(function () use ($alert): void {
                Notification::send(User::query()->admins()->get(), new LowStockNotification($alert));
            });

            return $alert;
        });
    }
}
