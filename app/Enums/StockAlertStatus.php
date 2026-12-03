<?php

namespace App\Enums;

/**
 * Status alert stok menipis.
 */
enum StockAlertStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aktif',
            self::Closed => 'Selesai',
        };
    }
}
