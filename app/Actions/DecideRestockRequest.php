<?php

namespace App\Actions;

use App\Enums\RestockStatus;
use App\Models\RestockRequest;
use App\Models\User;
use App\Notifications\RestockDecidedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Owner menyetujui atau menolak pengajuan restok (PRD O3, Alur 3 langkah 3, Aturan 8).
 *
 * Hanya pengajuan berstatus pending yang bisa diputuskan. Owner yang
 * memutuskan dicatat di approved_by (juga saat menolak), lalu admin pengaju diberi tahu.
 */
class DecideRestockRequest
{
    /**
     * @throws ValidationException
     */
    public function handle(RestockRequest $restock, bool $approve, User $owner): RestockRequest
    {
        return DB::transaction(function () use ($restock, $approve, $owner): RestockRequest {
            $restock = RestockRequest::query()->lockForUpdate()->findOrFail($restock->id);

            if ($restock->status !== RestockStatus::Pending) {
                throw ValidationException::withMessages([
                    'restock' => 'Pengajuan ini sudah diputuskan sebelumnya.',
                ]);
            }

            $restock->update([
                'status' => $approve ? RestockStatus::Approved : RestockStatus::Rejected,
                'approved_by' => $owner->id,
            ]);

            DB::afterCommit(function () use ($restock): void {
                $restock->requestedBy->notify(new RestockDecidedNotification($restock));
            });

            return $restock;
        });
    }
}
