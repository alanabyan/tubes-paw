<?php

namespace App\Notifications;

use App\Models\RestockRequest;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Ada pengajuan restok baru yang menunggu keputusan owner (PRD O3, Alur 3 langkah 2).
 */
class RestockRequestedNotification extends Notification
{
    public function __construct(public RestockRequest $restock) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, message: string, level: string, route: string, route_params: array<int, mixed>, restock_request_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $this->restock->loadMissing(['product', 'supplier', 'requestedBy']);

        return [
            'title' => "Pengajuan restok {$this->restock->product->name}",
            'message' => sprintf(
                '%s mengajukan %s kg dari %s. Mohon disetujui atau ditolak.',
                $this->restock->requestedBy->name,
                Number::format((float) $this->restock->requested_kg, maxPrecision: 2, locale: 'id'),
                $this->restock->supplier->name,
            ),
            'level' => 'warning',
            'route' => 'owner.restocks.index',
            'route_params' => [],
            'restock_request_id' => $this->restock->id,
        ];
    }
}
