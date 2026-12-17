<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Database\Factories\DeliveryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengiriman Lalamove untuk pesanan bertipe antar.
 */
class Delivery extends Model
{
    /** @use HasFactory<DeliveryFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'dropoff_address',
        'dropoff_lat',
        'dropoff_lng',
        'service_type',
        'lalamove_quotation_id',
        'lalamove_order_id',
        'fee',
        'driver_name',
        'driver_phone',
        'plate',
        'share_link',
        'status',
        'booked_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dropoff_lat' => 'decimal:7',
            'dropoff_lng' => 'decimal:7',
            'fee' => 'integer',
            'status' => DeliveryStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    /**
     * @return HasMany<DeliveryTrackingLog, $this>
     */
    public function trackingLogs(): HasMany
    {
        return $this->hasMany(DeliveryTrackingLog::class);
    }

    /**
     * Jarak garis lurus dari gudang ke titik antar, dalam km (rumus haversine).
     *
     * Null bila koordinat gudang belum diatur.
     */
    public function distanceFromWarehouseKm(): ?float
    {
        $warehouseLat = config('services.warehouse.lat');
        $warehouseLng = config('services.warehouse.lng');

        if (! is_numeric($warehouseLat) || ! is_numeric($warehouseLng) || $this->dropoff_lat === null || $this->dropoff_lng === null) {
            return null;
        }

        return self::distanceKm((float) $warehouseLat, (float) $warehouseLng, (float) $this->dropoff_lat, (float) $this->dropoff_lng);
    }

    /**
     * Jarak garis lurus dari posisi kurir terakhir ke titik antar, dalam km.
     */
    public function driverDistanceToDropoffKm(): ?float
    {
        $location = $this->latestDriverLocation();

        if ($location === null || $this->dropoff_lat === null || $this->dropoff_lng === null) {
            return null;
        }

        return self::distanceKm((float) $location->lat, (float) $location->lng, (float) $this->dropoff_lat, (float) $this->dropoff_lng);
    }

    /**
     * Log webhook terbaru yang membawa koordinat driver.
     *
     * Memakai relasi trackingLogs yang sudah dimuat bila ada (urut terbaru dulu).
     */
    public function latestDriverLocation(): ?DeliveryTrackingLog
    {
        return $this->trackingLogs
            ->filter(fn (DeliveryTrackingLog $log): bool => $log->lat !== null && $log->lng !== null)
            ->sortByDesc('logged_at')
            ->first();
    }

    /**
     * Foto driver dari webhook DRIVER_ASSIGNED terakhir, bila Lalamove mengirimkannya (URL https saja).
     */
    public function driverPhotoUrl(): ?string
    {
        return $this->trackingLogs
            ->where('status', 'DRIVER_ASSIGNED')
            ->sortByDesc('logged_at')
            ->map(fn (DeliveryTrackingLog $log): mixed => data_get($log->raw_payload, 'data.driver.photo'))
            ->first(fn (mixed $url): bool => is_string($url) && str_starts_with($url, 'https://'));
    }

    /**
     * Rumus haversine, dalam km.
     */
    private static function distanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
