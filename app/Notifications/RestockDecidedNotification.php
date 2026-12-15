<?php

namespace App\Notifications;

use App\Enums\RestockStatus;
use App\Models\RestockRequest;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Owner sudah memutuskan pengajuan restok; dikirim ke admin pengaju (PRD Alur 3 langkah 3).
 */
class RestockDecidedNotification extends Notification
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
        $this->restock->loadMissing(['product', 'approvedBy']);
        $approved = $this->restock->status === RestockStatus::Approved;
        $kg = Number::format((float) $this->restock->requested_kg, maxPrecision: 2, locale: 'id');

        return [
            'title' => $approved
                ? "Restok {$this->restock->product->name} disetujui"
                : "Restok {$this->restock->product->name} ditolak",
            'message' => $approved
                ? "{$this->restock->approvedBy->name} menyetujui {$kg} kg. Catat penerimaan saat barang datang."
                : "{$this->restock->approvedBy->name} menolak pengajuan {$kg} kg.",
            'level' => $approved ? 'info' : 'danger',
            'route' => 'admin.restocks.index',
            'route_params' => [],
            'restock_request_id' => $this->restock->id,
        ];
    }
}
