<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Admin atau owner. Hanya dibuat lewat seeder (PRD Aturan 10).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Semua pengguna berperan admin (penerima notifikasi operasional).
     */
    #[Scope]
    protected function admins(Builder $query): void
    {
        $query->where('role', UserRole::Admin);
    }

    /**
     * Semua pengguna berperan owner (penerima notifikasi pengajuan restok).
     */
    #[Scope]
    protected function owners(Builder $query): void
    {
        $query->where('role', UserRole::Owner);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    /**
     * URL dashboard sesuai peran user.
     */
    public function dashboardUrl(): string
    {
        return match ($this->role) {
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Owner => route('owner.dashboard'),
        };
    }

    /**
     * Pengajuan restok yang dibuat user ini (admin).
     *
     * @return HasMany<RestockRequest, $this>
     */
    public function requestedRestocks(): HasMany
    {
        return $this->hasMany(RestockRequest::class, 'requested_by');
    }

    /**
     * Pengajuan restok yang disetujui/ditolak user ini (owner).
     *
     * @return HasMany<RestockRequest, $this>
     */
    public function approvedRestocks(): HasMany
    {
        return $this->hasMany(RestockRequest::class, 'approved_by');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<Delivery, $this>
     */
    public function bookedDeliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'booked_by');
    }

    /**
     * @return HasMany<ProductPrice, $this>
     */
    public function priceChanges(): HasMany
    {
        return $this->hasMany(ProductPrice::class, 'changed_by');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function handledOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'handled_by');
    }
}
