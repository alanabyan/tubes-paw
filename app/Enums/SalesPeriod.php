<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

/**
 * Pengelompokan grafik penjualan owner (PRD O2: per hari, minggu, bulan).
 */
enum SalesPeriod: string
{
    case Daily = 'harian';
    case Weekly = 'mingguan';
    case Monthly = 'bulanan';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Harian (30 hari)',
            self::Weekly => 'Mingguan (12 minggu)',
            self::Monthly => 'Bulanan (12 bulan)',
        };
    }

    /**
     * Satuan satu kelompok, mis. "Omzet per hari".
     */
    public function unit(): string
    {
        return match ($this) {
            self::Daily => 'hari',
            self::Weekly => 'minggu',
            self::Monthly => 'bulan',
        };
    }

    /**
     * Banyaknya kelompok yang ditampilkan, termasuk kelompok berjalan.
     */
    public function bucketCount(): int
    {
        return match ($this) {
            self::Daily => 30,
            self::Weekly => 12,
            self::Monthly => 12,
        };
    }

    /**
     * Awal kelompok yang memuat $moment (minggu dimulai Senin).
     */
    public function bucketStart(Carbon $moment): Carbon
    {
        return match ($this) {
            self::Daily => $moment->copy()->startOfDay(),
            self::Weekly => $moment->copy()->startOfWeek(Carbon::MONDAY),
            self::Monthly => $moment->copy()->startOfMonth(),
        };
    }

    public function previousBucket(Carbon $bucketStart): Carbon
    {
        return match ($this) {
            self::Daily => $bucketStart->copy()->subDay(),
            self::Weekly => $bucketStart->copy()->subWeek(),
            self::Monthly => $bucketStart->copy()->subMonthNoOverflow(),
        };
    }

    public function bucketLabel(Carbon $bucketStart): string
    {
        return match ($this) {
            self::Daily => $bucketStart->translatedFormat('j M'),
            self::Weekly => 'Mg '.$bucketStart->translatedFormat('j M'),
            self::Monthly => $bucketStart->translatedFormat('M Y'),
        };
    }
}
