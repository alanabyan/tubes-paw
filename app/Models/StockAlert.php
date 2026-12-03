<?php

namespace App\Models;

use App\Enums\StockAlertStatus;
use Database\Factories\StockAlertFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alert stok menipis; satu alert aktif per produk.
 */
class StockAlert extends Model
{
    /** @use HasFactory<StockAlertFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'stock_kg',
        'min_stock_kg',
        'status',
        'restock_request_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_kg' => 'decimal:2',
            'min_stock_kg' => 'decimal:2',
            'status' => StockAlertStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<RestockRequest, $this>
     */
    public function restockRequest(): BelongsTo
    {
        return $this->belongsTo(RestockRequest::class);
    }
}
