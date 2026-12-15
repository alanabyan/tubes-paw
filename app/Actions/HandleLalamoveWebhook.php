<?php

namespace App\Actions;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\User;
use App\Notifications\CourierNeedsAttentionNotification;
use App\Services\Lalamove;
use App\Services\LalamoveException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Proses webhook Lalamove yang signature-nya sudah dicek (PRD Alur 2 langkah 4–6, S4).
 *
 * Setiap event untuk order kita dicatat apa adanya di delivery_tracking_logs.
 * Event yang sama (eventId) tidak diproses dua kali, dan karena Lalamove tidak
 * menjamin urutan kiriman, event yang lebih lama dari event sejenis yang sudah
 * diterapkan hanya dicatat tanpa mengubah status.
 */
class HandleLalamoveWebhook
{
    /**
     * Status yang membuat kurir harus dipesan ulang.
     */
    private const FAILED_STATUSES = [DeliveryStatus::Canceled, DeliveryStatus::Rejected, DeliveryStatus::Expired];

    /**
     * Status yang berarti sudah ada driver untuk order ini.
     */
    private const DRIVER_STATUSES = [DeliveryStatus::OnGoing, DeliveryStatus::PickedUp, DeliveryStatus::Completed];

    public function __construct(private Lalamove $lalamove) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return bool false bila event bukan untuk order kita (diakui lalu diabaikan)
     */
    public function handle(array $payload): bool
    {
        $eventType = (string) data_get($payload, 'eventType', '');
        $orderId = (string) data_get($payload, $eventType === 'ORDER_REPLACED' ? 'data.prevOrderId' : 'data.order.orderId', '');

        if ($orderId === '') {
            return false;
        }

        return DB::transaction(function () use ($payload, $eventType, $orderId): bool {
            $delivery = Delivery::query()->where('lalamove_order_id', $orderId)->lockForUpdate()->first();

            if ($delivery === null) {
                return false;
            }

            $eventId = data_get($payload, 'eventId');

            if (is_string($eventId) && $delivery->trackingLogs()->where('raw_payload->eventId', $eventId)->exists()) {
                return true;
            }

            $loggedAt = $this->eventTime($payload);
            $isLatest = ! $delivery->trackingLogs()
                ->where('raw_payload->eventType', $eventType)
                ->where('logged_at', '>', $loggedAt)
                ->exists();

            $delivery->trackingLogs()->create([
                'status' => $eventType === 'ORDER_STATUS_CHANGED' ? (string) data_get($payload, 'data.order.status') : $eventType,
                'lat' => is_numeric(data_get($payload, 'data.location.lat')) ? data_get($payload, 'data.location.lat') : null,
                'lng' => is_numeric(data_get($payload, 'data.location.lng')) ? data_get($payload, 'data.location.lng') : null,
                'raw_payload' => $payload,
                'logged_at' => $loggedAt,
            ]);

            if ($isLatest) {
                match ($eventType) {
                    'ORDER_STATUS_CHANGED' => $this->applyStatus($delivery, $payload),
                    'DRIVER_ASSIGNED' => $delivery->update([
                        'driver_name' => data_get($payload, 'data.driver.name') ?: null,
                        'driver_phone' => data_get($payload, 'data.driver.phone') ?: null,
                        'plate' => data_get($payload, 'data.driver.plateNumber') ?: null,
                    ]),
                    // Lalamove CS membatalkan order lama dan membuat salinannya (cancel-and-clone).
                    'ORDER_REPLACED' => $delivery->update([
                        'lalamove_order_id' => (string) data_get($payload, 'data.order.orderId'),
                        'status' => DeliveryStatus::AssigningDriver,
                        'driver_name' => null,
                        'driver_phone' => null,
                        'plate' => null,
                    ]),
                    default => null,
                };
            }

            return true;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyStatus(Delivery $delivery, array $payload): void
    {
        $status = DeliveryStatus::tryFrom(strtolower((string) data_get($payload, 'data.order.status')));

        if ($status === null || $status === DeliveryStatus::NotBooked) {
            return;
        }

        $wasFailed = in_array($delivery->status, self::FAILED_STATUSES, true);

        $delivery->fill(['status' => $status]);

        if (filled(data_get($payload, 'data.order.shareLink'))) {
            $delivery->share_link = data_get($payload, 'data.order.shareLink');
        }

        // Driver menolak setelah menerima order: Lalamove mencari driver baru.
        if ($status === DeliveryStatus::AssigningDriver) {
            $delivery->fill(['driver_name' => null, 'driver_phone' => null, 'plate' => null]);
        }

        $driverId = data_get($payload, 'data.order.driverId');

        // Cadangan bila event DRIVER_ASSIGNED tidak masuk: ambil data driver dari API.
        if (in_array($status, self::DRIVER_STATUSES, true) && $delivery->driver_name === null && is_string($driverId) && $driverId !== '') {
            $this->fillDriverFromApi($delivery, $driverId);
        }

        $delivery->save();

        $order = $delivery->order;

        if ($status === DeliveryStatus::Completed && $order->status === OrderStatus::Shipping) {
            $order->update(['status' => OrderStatus::Delivered]);
        }

        if (in_array($status, self::FAILED_STATUSES, true) && ! $wasFailed) {
            DB::afterCommit(function () use ($delivery): void {
                Notification::send(User::query()->admins()->get(), new CourierNeedsAttentionNotification($delivery));
            });
        }
    }

    private function fillDriverFromApi(Delivery $delivery, string $driverId): void
    {
        try {
            $driver = $this->lalamove->driver($delivery->lalamove_order_id, $driverId);
        } catch (LalamoveException $exception) {
            Log::warning('Data driver Lalamove belum bisa diambil', ['delivery_id' => $delivery->id, 'error' => $exception->getMessage()]);

            return;
        }

        $delivery->fill(['driver_name' => $driver['name'], 'driver_phone' => $driver['phone'], 'plate' => $driver['plate']]);
    }

    /**
     * Waktu kejadian dari timestamp (detik Unix), sesuai saran Lalamove untuk mengurutkan event.
     *
     * data.updatedAt tidak dipakai lebih dulu: di sandbox isinya jam lokal berakhiran "Z"
     * (7 jam meleset) dan hanya sampai menit.
     *
     * @param  array<string, mixed>  $payload
     */
    private function eventTime(array $payload): Carbon
    {
        $timestamp = data_get($payload, 'timestamp');

        if (is_numeric($timestamp)) {
            $seconds = (int) $timestamp > 9_999_999_999 ? intdiv((int) $timestamp, 1000) : (int) $timestamp;

            return Carbon::createFromTimestamp($seconds, config('app.timezone'));
        }

        $updatedAt = data_get($payload, 'data.updatedAt');

        return is_string($updatedAt) && $updatedAt !== '' ? Carbon::parse($updatedAt)->timezone(config('app.timezone')) : now();
    }
}
