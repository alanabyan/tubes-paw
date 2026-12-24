<?php

namespace App\Enums;

/**
 * Status pengiriman, mengikuti status order Lalamove.
 */
enum DeliveryStatus: string
{
    case NotBooked = 'not_booked';
    case AssigningDriver = 'assigning_driver';
    case OnGoing = 'on_going';
    case PickedUp = 'picked_up';
    case Completed = 'completed';
    case Canceled = 'canceled';
    case Rejected = 'rejected';
    case Expired = 'expired';

    /**
     * Status gagal: kurir harus dipesan ulang.
     *
     * @return list<self>
     */
    public static function failed(): array
    {
        return [self::Canceled, self::Rejected, self::Expired];
    }

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotBooked => 'Belum dipesan',
            self::AssigningDriver => 'Mencari driver',
            self::OnGoing => 'Driver menuju lokasi',
            self::PickedUp => 'Barang dibawa driver',
            self::Completed => 'Selesai',
            self::Canceled => 'Dibatalkan',
            self::Rejected => 'Ditolak',
            self::Expired => 'Kedaluwarsa',
        };
    }
}
