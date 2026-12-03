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
    case Shipping = 'shipping';
    case Delivered = 'delivered';
    case ReadyForPickup = 'ready_for_pickup';
    case PickedUp = 'picked_up';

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
            self::Shipping => 'Sedang dikirim',
            self::Delivered => 'Terkirim',
            self::ReadyForPickup => 'Siap diambil',
            self::PickedUp => 'Sudah diambil',
        };
    }
}
