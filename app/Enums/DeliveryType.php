<?php

namespace App\Enums;

/**
 * Cara pesanan sampai ke pelanggan.
 */
enum DeliveryType: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Antar (Lalamove)',
            self::Pickup => 'Ambil di tempat',
        };
    }
}
