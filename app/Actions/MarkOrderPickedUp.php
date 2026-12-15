<?php

namespace App\Actions;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Admin menandai pesanan sudah diambil pelanggan (PRD A10, Alur 2b langkah 4, Aturan 17).
 *
 * Admin mengetik kode pesanan yang disebut pengambil dan nama atau no. HP-nya.
 * Keduanya harus cocok dengan pesanan; waktu dan admin yang menandai dicatat.
 */
class MarkOrderPickedUp
{
    /**
     * @throws ValidationException
     */
    public function handle(Order $order, string $code, string $contact, User $admin): Order
    {
        return DB::transaction(function () use ($order, $code, $contact, $admin): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->delivery_type !== DeliveryType::Pickup || $order->status !== OrderStatus::ReadyForPickup) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan harus berstatus siap diambil sebelum ditandai sudah diambil.',
                ]);
            }

            if (mb_strtoupper(trim($code)) !== $order->code) {
                throw ValidationException::withMessages([
                    'code' => 'Kode pesanan yang disebut pengambil tidak cocok dengan pesanan ini.',
                ]);
            }

            if (! $this->contactMatches($order, $contact)) {
                throw ValidationException::withMessages([
                    'contact' => 'Nama atau no. HP pengambil tidak cocok dengan data pemesan.',
                ]);
            }

            $order->update([
                'status' => OrderStatus::PickedUp,
                'picked_up_at' => now(),
                'handled_by' => $admin->id,
            ]);

            return $order;
        });
    }

    /**
     * Cocok bila sama dengan nama pemesan (tanpa beda huruf besar/spasi) atau no. HP-nya.
     */
    private function contactMatches(Order $order, string $contact): bool
    {
        $normalizeName = fn (string $name): string => Str::of($name)->squish()->lower()->value();

        return $normalizeName($contact) === $normalizeName($order->customer_name)
            || CheckoutRequest::normalizePhone($contact) === $order->phone;
    }
}
