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

        $latDelta = deg2rad((float) $this->dropoff_lat - (float) $warehouseLat);
        $lngDelta = deg2rad((float) $this->dropoff_lng - (float) $warehouseLng);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad((float) $warehouseLat)) * cos(deg2rad((float) $this->dropoff_lat)) * sin($lngDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
