<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Database\Factories\DeliveryTrackingLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Catatan status/lokasi dari webhook Lalamove.
 */
class DeliveryTrackingLog extends Model
{
    /** @use HasFactory<DeliveryTrackingLogFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'delivery_id',
        'status',
        'lat',
        'lng',
        'raw_payload',
        'logged_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'raw_payload' => 'array',
            'logged_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Delivery, $this>
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    /**
     * Label berbahasa Indonesia untuk status/event Lalamove yang dicatat.
     */
    public function label(): string
    {
        return DeliveryStatus::tryFrom(strtolower($this->status))?->label() ?? match ($this->status) {
            'DRIVER_ASSIGNED' => 'Driver ditugaskan',
            'ORDER_REPLACED' => 'Order diganti oleh Lalamove',
            'ORDER_AMOUNT_CHANGED' => 'Biaya order berubah',
            'ORDER_EDITED' => 'Order diubah',
            default => Str::of($this->status)->replace('_', ' ')->lower()->ucfirst()->value(),
        };
    }

    /**
     * Event yang perlu ditampilkan ke pelanggan (perubahan status dan driver).
     */
    public function isCustomerFacing(): bool
    {
        return DeliveryStatus::tryFrom(strtolower($this->status)) !== null || $this->status === 'DRIVER_ASSIGNED';
    }
}
