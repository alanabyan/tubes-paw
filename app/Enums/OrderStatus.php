<?php

namespace App\Enums;

/**
 * Status pesanan (PRD Aturan 16).
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Expired = 'expired';
    case Failed = 'failed';
    case NeedsRefund = 'needs_refund';
    case Refunded = 'refunded';
    case Shipping = 'shipping';
    case Delivered = 'delivered';
    case ReadyForPickup = 'ready_for_pickup';
    case PickedUp = 'picked_up';

    /**
     * Status yang dihitung sebagai penjualan: sudah lunas dan tidak perlu dikembalikan dananya.
     *
     * @return list<self>
     */
    public static function sold(): array
    {
        return [self::Paid, self::Shipping, self::Delivered, self::ReadyForPickup, self::PickedUp];
    }

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu pembayaran',
            self::Paid => 'Lunas',
            self::Expired => 'Kedaluwarsa',
            self::Failed => 'Gagal',
            self::NeedsRefund => 'Perlu pengembalian dana',
            self::Refunded => 'Dana dikembalikan',
            self::Shipping => 'Sedang dikirim',
            self::Delivered => 'Terkirim',
            self::ReadyForPickup => 'Siap diambil',
            self::PickedUp => 'Sudah diambil',
        };
    }
}
