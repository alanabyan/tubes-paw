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
}
