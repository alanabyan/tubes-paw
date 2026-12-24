<?php

namespace App\Enums;

use App\Models\Order;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * Tab halaman Pesanan admin: status pesanan dikelompokkan menurut siapa yang ditunggu.
 *
 * Selain Semua, tiap pesanan masuk tepat satu tab.
 */
enum OrderTab: string
{
    case All = 'semua';
    case NeedsAction = 'perlu-dikerjakan';
    case AwaitingPayment = 'menunggu-pembayaran';
    case ReadyForPickup = 'siap-diambil';
    case Shipping = 'sedang-dikirim';
    case Finished = 'selesai';
    case Cancelled = 'batal';

    /**
     * Label berbahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::All => 'Semua',
            self::NeedsAction => 'Perlu dikerjakan',
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::ReadyForPickup => 'Siap diambil',
            self::Shipping => 'Sedang dikirim',
            self::Finished => 'Selesai',
            self::Cancelled => 'Batal',
        };
    }

    /**
     * Tab yang pesanannya masih berjalan, jadi jumlahnya berguna ditampilkan.
     *
     * @return list<self>
     */
    public static function counted(): array
    {
        return [self::NeedsAction, self::AwaitingPayment, self::ReadyForPickup, self::Shipping];
    }

    /**
     * Pesan bila tab ini kosong.
     */
    public function emptyMessage(): string
    {
        return match ($this) {
            self::All => 'Belum ada pesanan.',
            self::NeedsAction => 'Tidak ada pesanan yang perlu dikerjakan.',
            self::AwaitingPayment => 'Tidak ada pesanan yang menunggu pembayaran.',
            self::ReadyForPickup => 'Tidak ada barang yang menunggu diambil.',
            self::Shipping => 'Tidak ada pesanan yang sedang dikirim.',
            self::Finished => 'Belum ada pesanan yang selesai.',
            self::Cancelled => 'Tidak ada pesanan yang batal.',
        };
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function apply(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::NeedsAction => $query->waitingForAdmin(),
            self::AwaitingPayment => $query->where('status', OrderStatus::PendingPayment)->where('expires_at', '>', now()),
            self::ReadyForPickup => $query->where('status', OrderStatus::ReadyForPickup),
            // Kurir yang gagal masuk "Perlu dikerjakan", bukan di sini.
            self::Shipping => $query->where('status', OrderStatus::Shipping)
                ->whereDoesntHave('delivery', fn (Builder $delivery) => $delivery->whereIn('status', DeliveryStatus::failed())),
            self::Finished => $query->whereIn('status', [OrderStatus::Delivered, OrderStatus::PickedUp, OrderStatus::Refunded]),
            // Pesanan yang lewat batas bayar sudah batal walau cron belum sempat mengubah statusnya.
            self::Cancelled => $query->where(fn (Builder $order) => $order
                ->whereIn('status', [OrderStatus::Expired, OrderStatus::Failed])
                ->orWhere(fn (Builder $order) => $order->where('status', OrderStatus::PendingPayment)->where('expires_at', '<=', now()))),
        };
    }
}
