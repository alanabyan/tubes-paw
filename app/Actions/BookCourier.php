<?php

namespace App\Actions;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\Lalamove;
use App\Services\LalamoveException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Admin mengonfirmasi pemesanan kurir Lalamove (PRD A5, Alur 2 langkah 3).
 *
 * Memakai quotation yang sudah dilihat admin. Bila quotation itu kedaluwarsa
 * (atau hampir), diminta quotation baru dulu. Pesanan dikunci selama proses
 * supaya satu pesanan tidak bisa dipesankan kurir dua kali.
 */
class BookCourier
{
    /**
     * Quotation yang tersisa kurang dari ini dianggap kedaluwarsa.
     */
    private const QUOTE_MIN_REMAINING_SECONDS = 60;

    public function __construct(private Lalamove $lalamove, private QuoteCourier $quoteCourier) {}

    /**
     * @param  array{quotation_id: string, fee: int, expires_at: string, stop_ids: list<string>}|null  $quote
     *
     * @throws ValidationException
     */
    public function handle(Order $order, ?array $quote, User $admin): Delivery
    {
        return DB::transaction(function () use ($order, $quote, $admin): Delivery {
            $order = Order::query()->with('delivery')->lockForUpdate()->findOrFail($order->id);

            QuoteCourier::ensureBookable($order);

            if ($quote === null || Carbon::parse($quote['expires_at'])->subSeconds(self::QUOTE_MIN_REMAINING_SECONDS)->isPast()) {
                $quote = $this->quoteCourier->handle($order);
            }

            $placed = $this->placeOrder($order, $quote);

            $order->delivery->update([
                'lalamove_quotation_id' => $quote['quotation_id'],
                'lalamove_order_id' => $placed['order_id'],
                'fee' => $placed['fee'] ?? $quote['fee'],
                'share_link' => $placed['share_link'],
                'status' => DeliveryStatus::tryFrom(strtolower($placed['status'])) ?? DeliveryStatus::AssigningDriver,
                'booked_by' => $admin->id,
                'driver_name' => null,
                'driver_phone' => null,
                'plate' => null,
            ]);

            $order->update(['status' => OrderStatus::Shipping]);

            return $order->delivery;
        });
    }

    /**
     * @param  array{quotation_id: string, fee: int, expires_at: string, stop_ids: list<string>}  $quote
     * @return array{order_id: string, status: string, share_link: ?string, fee: ?int}
     *
     * @throws ValidationException
     */
    private function placeOrder(Order $order, array &$quote): array
    {
        $recipient = [
            'name' => $order->customer_name,
            'phone' => $order->phone,
            'remarks' => "Pesanan {$order->code}. {$order->delivery->dropoff_address}",
        ];

        try {
            try {
                return $this->lalamove->placeOrder($quote, $recipient, $order->code);
            } catch (LalamoveException $exception) {
                if (! $exception->hasError('ERR_QUOTATION_EXPIRED')) {
                    throw $exception;
                }

                // Quotation keburu kedaluwarsa di sisi Lalamove: minta ulang sekali.
                $quote = $this->quoteCourier->handle($order);

                return $this->lalamove->placeOrder($quote, $recipient, $order->code);
            }
        } catch (LalamoveException $exception) {
            Log::warning('Pemesanan kurir Lalamove gagal', ['order' => $order->code, 'error' => $exception->getMessage()]);

            throw ValidationException::withMessages([
                'courier' => 'Lalamove menolak pemesanan kurir. Coba cek ongkir lagi lalu pesan ulang. ('.$exception->getMessage().')',
            ]);
        }
    }
}
