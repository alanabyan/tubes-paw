<?php

namespace App\Enums;

/**
 * Jenis mutasi stok.
 */
enum StockMovementType: string
{
    case Sale = 'sale';
    case Restock = 'restock';
    case Adjustment = 'adjustment';

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Penjualan',
            self::Restock => 'Restok',
            self::Adjustment => 'Penyesuaian',
        };
    }
}
