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

    /**
     * Aplikasi dan kanal bank untuk langkah pertama "Cara bayar" di halaman pesanan.
     */
    public function channels(): string
    {
        return match ($this) {
            self::Bca => 'm-BCA, KlikBCA, atau ATM BCA',
            self::Bni => 'BNI Mobile Banking, BNI Internet Banking, atau ATM BNI',
            self::Bri => 'BRImo, Internet Banking BRI, atau ATM BRI',
            self::Permata => 'PermataMobile X, PermataNet, atau ATM Permata',
        };
    }
}
