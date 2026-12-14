<?php

namespace App\Enums;

/**
 * Bank Virtual Account yang bisa dipilih pelanggan (Midtrans Core API, bank_transfer).
 */
enum VirtualAccountBank: string
{
    case Bca = 'bca';
    case Bni = 'bni';
    case Bri = 'bri';
    case Permata = 'permata';

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::Bca => 'BCA',
            self::Bni => 'BNI',
            self::Bri => 'BRI',
            self::Permata => 'Permata',
        };
    }
}
