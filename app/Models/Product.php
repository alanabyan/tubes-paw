<?php

namespace App\Models;

use App\Enums\CoffeeType;
use App\Enums\OrderStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * Produk biji kopi. Stok hanya boleh berubah lewat stock_movements (PRD Aturan 4).
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Batas skala takaran stok, dalam kelipatan batas minimum.
     */
    private const MAX_GAUGE_SCALE = 8;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'origin',
        'image_path',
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
     * Produk yang tampil di katalog.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Cari menurut nama atau asal kopi. Semua kata harus cocok, urutannya bebas.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', $search, flags: PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(fn (Builder $query) => $query
                ->whereLike('name', "%{$word}%")
                ->orWhereLike('origin', "%{$word}%"));
        }
    }

    /**
     * Tambahkan kolom `reserved_kg`: total kg di pesanan `pending_payment`
     * yang VA-nya belum kedaluwarsa (PRD Aturan 18).
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function withReservedKg(Builder $query): void
    {
        $query->withSum(['orderItems as reserved_kg' => function (Builder $items): void {
            $items->whereHas('order', function (Builder $order): void {
                $order->where('status', OrderStatus::PendingPayment)
                    ->where('expires_at', '>', now());
            });
        }], 'qty_kg');
    }

    /**
     * URL foto produk, atau null bila belum ada foto (tampilan memakai ikon cadangan).
     */
    public function imageUrl(): ?string
    {
        return $this->uploadedPhotoUrl(ProductPhoto::SIZE_LARGE)
            ?? ($this->image_path ? asset($this->image_path) : null);
    }

    /**
     * URL foto versi kecil (WebP 640px di folder "kecil" di samping foto aslinya) untuk kartu dan pratinjau.
     * Bila versi kecilnya belum ada, kembali ke foto asli.
     */
    public function thumbnailUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if ($uploadedPhotoUrl = $this->uploadedPhotoUrl(ProductPhoto::SIZE_SMALL)) {
            return $uploadedPhotoUrl;
        }

        $thumbnailPath = dirname($this->image_path).'/kecil/'.pathinfo($this->image_path, PATHINFO_FILENAME).'.webp';

        return is_file(public_path($thumbnailPath)) ? asset($thumbnailPath) : $this->imageUrl();
    }

    /**
     * URL foto versi besar (WebP "-besar" di folder "kecil") untuk halaman detail, atau null bila belum ada.
     */
    public function largePhotoUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if ($uploadedPhotoUrl = $this->uploadedPhotoUrl(ProductPhoto::SIZE_LARGE)) {
            return $uploadedPhotoUrl;
        }

        $largePath = dirname($this->image_path).'/kecil/'.pathinfo($this->image_path, PATHINFO_FILENAME).'-besar.webp';

        return is_file(public_path($largePath)) ? asset($largePath) : null;
    }

    /**
     * URL foto unggahan admin (ProductPhoto), atau null bila fotonya file bawaan di folder public.
     */
    private function uploadedPhotoUrl(string $size): ?string
    {
        if (! str_starts_with((string) $this->image_path, ProductPhoto::PATH_PREFIX)) {
            return null;
        }

        return route('products.photo', [
            'photo' => substr($this->image_path, strlen(ProductPhoto::PATH_PREFIX)),
            'size' => $size,
        ]);
    }

    /**
     * Stok yang masih bisa dibeli = stok fisik − reservasi.
     *
     * Butuh scope `withReservedKg()`; tanpa itu reservasi dianggap 0.
     */
    public function availableStockKg(): float
    {
        return max(0, (float) $this->stock_kg - (float) ($this->reserved_kg ?? 0));
    }

    /**
     * Bisa dipesan bila stok tersedia cukup untuk minimal order.
     */
    public function canBeOrdered(): bool
    {
        return $this->is_active && $this->availableStockKg() >= $this->min_order_kg;
    }

    /**
     * Alasan jumlah tidak bisa dipesan, atau null bila valid (PRD Aturan 1, 18).
     *
     * Butuh scope `withReservedKg()` agar reservasi ikut dihitung.
     */
    public function orderQuantityProblem(int $qtyKg): ?string
    {
        $availableKg = (int) floor($this->availableStockKg());

        if (! $this->is_active || $availableKg < $this->min_order_kg) {
            return "Stok {$this->name} sedang habis.";
        }

        if ($qtyKg < $this->min_order_kg) {
            return "Minimal order {$this->name} adalah ".Number::format($this->min_order_kg, locale: 'id').' kg.';
        }

        if ($qtyKg > $availableKg) {
            return "Stok {$this->name} yang tersedia tinggal ".Number::format($availableKg, locale: 'id').' kg.';
        }

        return null;
    }

    /**
     * Stok menipis bila stok ≤ batas minimum (PRD Aturan 7).
     */
    public function isLowStock(): bool
    {
        return (float) $this->stock_kg <= (float) $this->min_stock_kg;
    }

    /**
     * Stok sebagai kelipatan batas minimum, atau null bila produk tidak punya batas minimum.
     *
     * `$incomingKg` ikut dihitung untuk melihat stok setelah barang datang.
     */
    public function stockRatio(float $incomingKg = 0): ?float
    {
        return $this->min_stock_kg > 0 ? ($this->stock_kg + $incomingKg) / $this->min_stock_kg : null;
    }

    /**
     * Skala bersama untuk takaran stok beberapa produk, dalam kelipatan batas minimum,
     * supaya garis batasnya sejajar.
     *
     * @param  Collection<int, Product>  $products
     */
    public static function stockGaugeScale(Collection $products): int
    {
        return self::gaugeScaleFor($products->map(fn (Product $product): ?float => $product->stockRatio()));
    }

    /**
     * Skala takaran untuk sekumpulan kelipatan batas minimum dari `stockRatio()`.
     *
     * @param  Collection<int, float|null>  $ratios
     */
    public static function gaugeScaleFor(Collection $ratios): int
    {
        return (int) min(self::MAX_GAUGE_SCALE, max(2, ceil($ratios->max() ?? 0)));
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
