<?php

namespace App\Models;

use Database\Factories\ProductPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat harga per kg sebuah produk.
 */
class ProductPrice extends Model
{
    /** @use HasFactory<ProductPriceFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'price_per_kg',
        'effective_from',
        'effective_to',
        'changed_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_kg' => 'integer',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
        ];
    }

    /**
     * Masa berlaku harga, misalnya "Sejak 5 Des 2026, 09.10" atau "1 Des sampai 5 Des 2026".
     */
    public function periodLabel(): string
    {
        $from = $this->effective_from;
        $to = $this->effective_to;

        if ($to === null) {
            return 'Sejak '.$from->translatedFormat('j M Y, H.i');
        }

        if ($from->isSameDay($to)) {
            return $from->translatedFormat('j M Y, H.i').' sampai '.$to->translatedFormat('H.i');
        }

        return $from->translatedFormat($from->isSameYear($to) ? 'j M' : 'j M Y').' sampai '.$to->translatedFormat('j M Y');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
