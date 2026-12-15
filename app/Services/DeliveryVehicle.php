<?php

namespace App\Services;

/**
 * Memilih jenis kendaraan Lalamove berdasarkan total berat pesanan (PRD Aturan 14).
 *
 * Daftar kendaraan dan muatannya ada di config/services.php (lalamove.vehicles),
 * diurutkan dari yang terkecil.
 */
class DeliveryVehicle
{
    /**
     * Kendaraan terkecil yang muat, atau null bila melebihi kendaraan terbesar.
     */
    public static function for(float $totalKg): ?string
    {
        foreach (self::all() as $serviceType => [$maxKg]) {
            if ($totalKg <= $maxKg) {
                return $serviceType;
            }
        }

        return null;
    }

    public static function label(string $serviceType): string
    {
        return self::all()[$serviceType][1] ?? $serviceType;
    }

    /**
     * Muatan kendaraan terbesar, dalam kg.
     */
    public static function maxKg(): int
    {
        return (int) collect(self::all())->max(fn (array $vehicle): int => $vehicle[0]);
    }

    /**
     * @return array<string, array{0: int, 1: string}>
     */
    private static function all(): array
    {
        return config('services.lalamove.vehicles', []);
    }
}
