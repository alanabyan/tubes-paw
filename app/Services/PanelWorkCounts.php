<?php

namespace App\Services;

use App\Enums\RestockStatus;
use App\Enums\StockAlertStatus;
use App\Models\Order;
use App\Models\RestockRequest;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Jumlah pekerjaan yang menunggu user, ditampilkan di menu samping panel.
 */
class PanelWorkCounts
{
    /**
     * Status pengajuan restok yang masih berjalan.
     *
     * @var list<RestockStatus>
     */
    public const RUNNING_RESTOCK_STATUSES = [RestockStatus::Pending, RestockStatus::Approved];

    /**
     * Jumlah per nama route menu; menu tanpa pekerjaan tidak ikut dihitung.
     *
     * @return array<string, int>
     */
    public function forUser(User $user): array
    {
        if ($user->isOwner()) {
            return [
                'owner.restocks.index' => RestockRequest::query()->where('status', RestockStatus::Pending)->count(),
            ];
        }

        return [
            'admin.orders.index' => Order::query()->waitingForAdmin()->count(),
            'admin.restocks.index' => $this->restocksForAdmin(),
        ];
    }

    /**
     * Stok menipis yang belum diajukan restok, ditambah restok disetujui yang barangnya belum dicatat datang.
     */
    private function restocksForAdmin(): int
    {
        $alertsWithoutRestock = StockAlert::query()
            ->where('status', StockAlertStatus::Open)
            ->whereDoesntHave('product.restockRequests', fn (Builder $query) => $query->whereIn('status', self::RUNNING_RESTOCK_STATUSES))
            ->count();

        return $alertsWithoutRestock + RestockRequest::query()->where('status', RestockStatus::Approved)->count();
    }
}
