<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonInterface;

/**
 * Langkah pesanan untuk halaman status pesanan pelanggan (desain Figma P5).
 *
 * Waktu tiap langkah diambil dari data yang memang tercatat: pesanan dibuat,
 * pembayaran lunas, log webhook Lalamove (kurir dipesan, barang dibawa driver,
 * selesai) dan waktu pesanan diambil di gudang. Langkah yang waktunya tidak
 * tercatat (mis. siap diambil) tampil tanpa jam.
 *
 * Order perlu sudah memuat relasi paidPayment dan delivery.trackingLogs.
 */
class OrderTimeline
{
    public function __construct(private Order $order) {}

    /**
     * Pesanan yang sudah lunas dan sedang atau sudah diproses punya timeline.
     */
    public function hasSteps(): bool
    {
        return in_array($this->order->status, OrderStatus::sold(), true);
    }

    /**
     * @return list<array{label: string, time: ?CarbonInterface, meta: ?string, state: 'done'|'current'|'todo'}>
     */
    public function steps(): array
    {
        if (! $this->hasSteps()) {
            return [];
        }

        $isPickup = $this->order->delivery_type === DeliveryType::Pickup;
        $steps = $isPickup ? $this->pickupSteps() : $this->deliverySteps();
        $reached = $this->reachedStep();

        return array_map(function (array $step, int $index) use ($reached): array {
            $state = match (true) {
                $index < $reached => 'done',
                $index === $reached => 'current',
                default => 'todo',
            };

            return [
                'label' => $state === 'current' ? $step['current'] : ($state === 'done' ? $step['done'] : $step['todo']),
                'time' => $state === 'todo' ? null : $step['time'],
                'meta' => $state === 'todo' ? null : $step['meta'],
                'state' => $state,
            ];
        }, $steps, array_keys($steps));
    }

    /**
     * Label dan nada badge status (Figma: Gold = selesai, Orange = perlu perhatian, Rust = gagal).
     *
     * @return array{label: string, tone: 'gold'|'orange'|'rust'|'neutral'}
     */
    public function badge(): array
    {
        $status = $this->order->status;

        if ($status === OrderStatus::PendingPayment && ! $this->order->isAwaitingPayment()) {
            $status = OrderStatus::Expired;
        }

        return match ($status) {
            OrderStatus::PendingPayment => ['label' => 'Menunggu pembayaran', 'tone' => 'orange'],
            OrderStatus::Paid => ['label' => 'Sedang dikemas', 'tone' => 'orange'],
            OrderStatus::Shipping => ['label' => 'Sedang diantar', 'tone' => 'orange'],
            OrderStatus::ReadyForPickup => ['label' => 'Siap diambil', 'tone' => 'orange'],
            OrderStatus::Delivered, OrderStatus::PickedUp => ['label' => 'Selesai', 'tone' => 'gold'],
            OrderStatus::Refunded => ['label' => $status->label(), 'tone' => 'neutral'],
            OrderStatus::Expired, OrderStatus::Failed, OrderStatus::NeedsRefund => ['label' => $status->label(), 'tone' => 'rust'],
        };
    }

    /**
     * Indeks langkah yang sedang berjalan; sama dengan jumlah langkah bila semuanya selesai.
     */
    private function reachedStep(): int
    {
        return match ($this->order->status) {
            OrderStatus::Paid => 2,
            OrderStatus::Shipping, OrderStatus::ReadyForPickup => 3,
            OrderStatus::Delivered => 5,
            OrderStatus::PickedUp => 4,
            default => 0,
        };
    }

    /**
     * @return list<array{done: string, current: string, todo: string, time: ?CarbonInterface, meta: ?string}>
     */
    private function deliverySteps(): array
    {
        $delivery = $this->order->delivery;
        $vehicle = $delivery ? 'Lalamove '.preg_replace('/\s*\(.*\)$/', '', DeliveryVehicle::label($delivery->service_type)) : null;
        $waitingForDriver = $delivery && in_array($delivery->status, [DeliveryStatus::NotBooked, DeliveryStatus::AssigningDriver, DeliveryStatus::OnGoing], true);

        return [
            ...$this->commonSteps(),
            [
                'done' => 'Biji kopi selesai dikemas',
                'current' => 'Biji kopi sedang dikemas',
                'todo' => 'Biji kopi dikemas',
                'time' => $this->firstLogTime(),
                'meta' => null,
            ],
            [
                'done' => 'Dibawa kurir',
                'current' => 'Sedang diantar',
                'todo' => 'Diantar',
                'time' => $this->firstLogTime(DeliveryStatus::PickedUp),
                'meta' => $waitingForDriver && $this->order->status === OrderStatus::Shipping
                    ? $vehicle.', '.lcfirst($delivery->status->label())
                    : $vehicle,
            ],
            [
                'done' => 'Selesai',
                'current' => 'Selesai',
                'todo' => 'Selesai',
                'time' => $this->firstLogTime(DeliveryStatus::Completed),
                'meta' => null,
            ],
        ];
    }

    /**
     * @return list<array{done: string, current: string, todo: string, time: ?CarbonInterface, meta: ?string}>
     */
    private function pickupSteps(): array
    {
        return [
            ...$this->commonSteps(),
            [
                'done' => 'Siap diambil di gudang',
                'current' => 'Biji kopi sedang dikemas',
                'todo' => 'Siap diambil di gudang',
                'time' => null,
                'meta' => null,
            ],
            [
                'done' => 'Sudah diambil',
                'current' => 'Menunggu kamu ambil di gudang',
                'todo' => 'Diambil di gudang',
                'time' => $this->order->picked_up_at,
                'meta' => null,
            ],
        ];
    }

    /**
     * @return list<array{done: string, current: string, todo: string, time: ?CarbonInterface, meta: ?string}>
     */
    private function commonSteps(): array
    {
        return [
            ['done' => 'Pesanan dibuat', 'current' => 'Pesanan dibuat', 'todo' => 'Pesanan dibuat', 'time' => $this->order->created_at, 'meta' => null],
            ['done' => 'Pembayaran diterima', 'current' => 'Pembayaran diterima', 'todo' => 'Pembayaran diterima', 'time' => $this->order->paidPayment?->paid_at, 'meta' => null],
        ];
    }

    /**
     * Waktu log Lalamove paling awal, atau paling awal untuk status tertentu.
     */
    private function firstLogTime(?DeliveryStatus $status = null): ?CarbonInterface
    {
        $logs = $this->order->delivery?->trackingLogs ?? collect();

        if ($status !== null) {
            $logs = $logs->filter(fn ($log): bool => strtolower($log->status) === $status->value);
        }

        return $logs->min('logged_at');
    }
}
