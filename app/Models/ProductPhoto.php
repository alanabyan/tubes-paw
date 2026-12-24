<?php

namespace App\Models;

use Database\Factories\ProductPhotoFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Foto produk unggahan admin, dalam dua ukuran. Tiap unggahan memakai id baru,
 * jadi alamat fotonya boleh disimpan browser selamanya.
 *
 * Produk menunjuk ke sini lewat `products.image_path` = "foto-produk/{id}".
 */
class ProductPhoto extends Model
{
    /** @use HasFactory<ProductPhotoFactory> */
    use HasFactory, HasUuids;

    public const PATH_PREFIX = 'foto-produk/';

    public const SIZE_SMALL = 'kecil';

    public const SIZE_LARGE = 'besar';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'mime_type',
        'large_base64',
        'small_base64',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'large_base64',
        'small_base64',
    ];

    /**
     * Nilai `products.image_path` untuk foto ini.
     */
    public function path(): string
    {
        return self::PATH_PREFIX.$this->id;
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
