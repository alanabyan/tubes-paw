<?php

namespace App\Models;

use App\Enums\CoffeeType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Produk biji kopi. Stok hanya boleh berubah lewat stock_movements (PRD Aturan 4).
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'origin',
        'min_stock_kg',
        'min_order_kg',
        'price_per_kg',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CoffeeType::class,
            'stock_kg' => 'decimal:2',
            'min_stock_kg' => 'decimal:2',
            'min_order_kg' => 'integer',
            'price_per_kg' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Stok menipis bila stok ≤ batas minimum (PRD Aturan 7).
     */
    public function isLowStock(): bool
    {
        return (float) $this->stock_kg <= (float) $this->min_stock_kg;
    }

    /**
     * @return HasMany<ProductPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<StockAlert, $this>
     */
    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    /**
     * @return HasMany<RestockRequest, $this>
     */
    public function restockRequests(): HasMany
    {
        return $this->hasMany(RestockRequest::class);
    }
}
