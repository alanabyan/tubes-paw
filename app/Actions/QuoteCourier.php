<?php

namespace App\Actions;

use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Lalamove;
use App\Services\LalamoveException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Minta quotation baru sebelum admin memesan kurir (PRD Alur 2 langkah 2).
 *
 * Ongkir yang dibayar pelanggan bisa berbeda dengan biaya aktual saat ini,
 * jadi admin melihat angkanya dulu sebelum mengonfirmasi.
 */
class QuoteCourier
{
    public function __construct(private Lalamove $lalamove) {}

    /**
     * @return array{quotation_id: string, fee: int, expires_at: string, stop_ids: list<string>}
     *
     * @throws ValidationException
     */
    public function handle(Order $order): array
    {
        self::ensureBookable($order);

        $delivery = $order->delivery;

        try {
            $quote = $this->lalamove->quote(
                $delivery->service_type,
                (float) $delivery->dropoff_lat,
                (float) $delivery->dropoff_lng,
                $delivery->dropoff_address,
            );
        } catch (LalamoveException $exception) {
            Log::warning('Quotation Lalamove gagal saat admin memesan kurir', ['order' => $order->code, 'error' => $exception->getMessage()]);

            throw ValidationException::withMessages([
                'courier' => 'Ongkir aktual belum bisa diambil dari Lalamove. Coba lagi sebentar lagi.',
            ]);
        }

        return [...$quote, 'expires_at' => $quote['expires_at']->toIso8601String()];
    }

    /**
     * Kurir bisa dipesan untuk pesanan antar yang sudah lunas dan belum punya kurir,
     * atau dipesan ulang bila order Lalamove sebelumnya batal/ditolak/kedaluwarsa.
     */
    public static function isBookable(Order $order): bool
    {
        $order->loadMissing('delivery');

        if ($order->delivery_type !== DeliveryType::Delivery || $order->delivery === null) {
            return false;
        }

        return ($order->status === OrderStatus::Paid && $order->delivery->status === DeliveryStatus::NotBooked)
            || ($order->status === OrderStatus::Shipping && in_array($order->delivery->status, [
                DeliveryStatus::Canceled,
                DeliveryStatus::Rejected,
                DeliveryStatus::Expired,
            ], true));
    }

    /**
     * @throws ValidationException
     */
    public static function ensureBookable(Order $order): void
    {
        if (! self::isBookable($order)) {
            throw ValidationException::withMessages([
                'courier' => 'Kurir hanya bisa dipesan untuk pesanan antar yang sudah lunas dan belum punya kurir yang berjalan.',
            ]);
        }

        if (blank(config('services.warehouse.contact_phone'))) {
            throw ValidationException::withMessages([
                'courier' => 'No. HP kontak gudang belum diatur (WAREHOUSE_CONTACT_PHONE). Lalamove membutuhkannya untuk driver.',
            ]);
        }
    }
}
