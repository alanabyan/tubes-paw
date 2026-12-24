<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pesanan pelanggan tamu (tanpa akun).
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Batas waktu bayar VA sejak checkout, dalam jam (PRD Aturan 6).
     */
    public const PAYMENT_WINDOW_HOURS = 12;

    /**
     * Huruf dan angka untuk kode pesanan, tanpa karakter yang mudah tertukar (0/O, 1/I/L).
     */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'customer_name',
        'phone',
        'email',
        'delivery_type',
        'status',
        'subtotal',
        'delivery_fee',
        'total',
        'expires_at',
        'picked_up_at',
        'handled_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_type' => DeliveryType::class,
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'delivery_fee' => 'integer',
            'total' => 'integer',
            'expires_at' => 'datetime',
            'picked_up_at' => 'datetime',
        ];
    }

    /**
     * Kode pesanan unik yang mudah dibacakan, misalnya FK-261214-7KQ2M.
     */
    public static function generateCode(): string
    {
        do {
            $random = collect(range(1, 5))
                ->map(fn (): string => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])
                ->implode('');

            $code = 'FK-'.now()->format('ymd').'-'.$random;
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Pesanan yang menunggu tindakan admin: lunas dan belum diproses, perlu pengembalian dana,
     * atau kurirnya gagal sehingga harus dipesan ulang. Barang yang siap diambil tidak termasuk,
     * karena yang ditunggu adalah pelanggannya.
     *
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function waitingForAdmin(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn('status', [OrderStatus::Paid, OrderStatus::NeedsRefund])
            ->orWhere(fn (Builder $query) => $query
                ->where('status', OrderStatus::Shipping)
                ->whereHas('delivery', fn (Builder $query) => $query->whereIn('status', DeliveryStatus::failed()))));
    }

    /**
     * Kurir Lalamove batal, ditolak, atau kedaluwarsa, sehingga harus dipesan ulang.
     */
    public function hasFailedCourier(): bool
    {
        return $this->status === OrderStatus::Shipping
            && $this->delivery !== null
            && in_array($this->delivery->status, DeliveryStatus::failed(), true);
    }

    /**
     * Tindakan admin berikutnya untuk pesanan ini, atau null bila tidak ada yang perlu dikerjakan.
     */
    public function nextAdminAction(): ?string
    {
        return match ($this->status) {
            OrderStatus::NeedsRefund => 'Kembalikan dana',
            OrderStatus::Paid => $this->delivery_type === DeliveryType::Pickup ? 'Siapkan barang' : 'Pesan kurir',
            OrderStatus::Shipping => $this->hasFailedCourier() ? 'Pesan ulang kurir' : null,
            OrderStatus::ReadyForPickup => 'Serahkan barang',
            default => null,
        };
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * VA yang masih bisa dibayar (status pending dan belum kedaluwarsa).
     *
     * @return HasOne<Payment, $this>
     */
    public function activePayment(): HasOne
    {
        return $this->hasOne(Payment::class)
            ->where('status', PaymentStatus::Pending)
            ->where('expires_at', '>', now())
            ->latest('id');
    }

    /**
     * Pembayaran VA yang melunasi pesanan ini.
     *
     * @return HasOne<Payment, $this>
     */
    public function paidPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', PaymentStatus::Paid)->latest('paid_at');
    }

    /**
     * Bukti bayar hanya untuk pesanan yang lunas dan tidak sedang menunggu pengembalian dana.
     */
    public function hasPaymentReceipt(): bool
    {
        return in_array($this->status, OrderStatus::sold(), true)
            && ($this->relationLoaded('paidPayment') ? $this->paidPayment !== null : $this->paidPayment()->exists());
    }

    /**
     * Pesanan masih menunggu pembayaran dan belum lewat batas waktu bayar.
     */
    public function isAwaitingPayment(): bool
    {
        return $this->status === OrderStatus::PendingPayment && $this->expires_at->isFuture();
    }

    /**
     * @return HasOne<Delivery, $this>
     */
    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
