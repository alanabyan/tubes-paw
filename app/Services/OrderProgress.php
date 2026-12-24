<?php

namespace App\Services;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonInterface;

/**
 * Empat langkah pesanan di halaman detail admin (desain Figma "Pesanan · Detail").
 *
 * Berbeda dari OrderTimeline milik pelanggan: di sini langkahnya disebut menurut
 * pekerjaan admin. Pesanan yang batal atau perlu pengembalian dana tidak punya langkah.
 *
 * Order perlu sudah memuat relasi paidPayment dan delivery.trackingLogs.
 */
class OrderProgress
{
    public function __construct(private Order $order) {}

    /**
     * @return list<array{label: string, time: ?CarbonInterface, state: 'done'|'current'|'todo'}>
     */
    public function steps(): array
    {
        $current = $this->currentStep();

        if ($current === null) {
            return [];
        }

        $created = ['label' => 'Pesanan dibuat', 'time' => $this->order->created_at];
        $paid = ['label' => $current === 1 ? 'Menunggu pembayaran' : 'Lunas', 'time' => $this->order->paidPayment?->paid_at];

        $steps = $this->order->delivery_type === DeliveryType::Pickup
            ? [
                $created,
                $paid,
                ['label' => $current > 2 ? 'Barang disiapkan' : 'Siapkan barang', 'time' => null],
                ['label' => $current > 3 ? 'Sudah diambil' : ($current === 3 ? 'Menunggu diambil' : 'Diambil pelanggan'), 'time' => $this->order->picked_up_at],
            ]
            : [
                $created,
                $paid,
                ['label' => $this->courierLabel($current), 'time' => $this->order->delivery?->trackingLogs->min('logged_at')],
                ['label' => $current === 3 ? 'Sedang dikirim' : 'Sampai di pelanggan', 'time' => $this->order->delivery?->trackingLogs->filter(fn ($log): bool => strtoupper($log->status) === 'COMPLETED')->min('logged_at')],
            ];

        return array_map(fn (array $step, int $index): array => [
            'label' => $step['label'],
            'time' => $index < $current ? $step['time'] : null,
            'state' => match (true) {
                $index < $current => 'done',
                $index === $current => 'current',
                default => 'todo',
            },
        ], $steps, array_keys($steps));
    }

    private function courierLabel(int $current): string
    {
        return match (true) {
            $current > 2 => 'Kurir dipesan',
            $this->order->hasFailedCourier() => 'Pesan ulang kurir',
            default => 'Pesan kurir',
        };
    }

    /**
     * Indeks langkah yang sedang berjalan (4 = semua selesai), atau null bila pesanan tidak berjalan.
     */
    private function currentStep(): ?int
    {
        return match ($this->order->status) {
            OrderStatus::PendingPayment => $this->order->isAwaitingPayment() ? 1 : null,
            OrderStatus::Paid => 2,
            OrderStatus::Shipping => $this->order->hasFailedCourier() ? 2 : 3,
            OrderStatus::ReadyForPickup => 3,
            OrderStatus::Delivered, OrderStatus::PickedUp => 4,
            default => null,
        };
    }
}
