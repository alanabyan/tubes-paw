<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja tamu, disimpan di session sebagai [product_id => qty_kg] (PRD C2).
 *
 * Harga dan stok selalu dibaca ulang dari database, jadi keranjang tidak
 * pernah menyimpan harga. Harga baru dikunci saat checkout.
 */
class Cart
{
    private const SESSION_KEY = 'cart';

    /**
     * Langkah tombol − dan + di panel keranjang (desain Figma P2).
     */
    public const STEP_KG = 10;

    public function __construct(private Session $session) {}

    /**
     * @return array<int, int> product_id => qty_kg
     */
    public function raw(): array
    {
        return $this->session->get(self::SESSION_KEY, []);
    }

    public function quantityOf(int $productId): int
    {
        return $this->raw()[$productId] ?? 0;
    }

    /**
     * Jumlah produk berbeda di keranjang (untuk badge di header).
     */
    public function count(): int
    {
        return count($this->raw());
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * Tambah jumlah produk; bila produk sudah ada, jumlahnya dijumlahkan.
     */
    public function add(int $productId, int $qtyKg): void
    {
        $this->set($productId, $this->quantityOf($productId) + $qtyKg);
    }

    public function set(int $productId, int $qtyKg): void
    {
        $items = $this->raw();
        $items[$productId] = $qtyKg;

        $this->session->put(self::SESSION_KEY, $items);
    }

    public function remove(int $productId): void
    {
        $items = $this->raw();
        unset($items[$productId]);

        $this->session->put(self::SESSION_KEY, $items);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Isi keranjang lengkap dengan produk, subtotal, dan masalah (bila ada).
     *
     * Produk yang sudah dinonaktifkan atau dihapus otomatis dikeluarkan.
     *
     * @return Collection<int, array{product: Product, qty_kg: int, subtotal: int, problem: ?string}>
     */
    public function lines(): Collection
    {
        $items = $this->raw();

        if ($items === []) {
            return collect();
        }

        $products = Product::query()
            ->active()
            ->withReservedKg()
            ->whereKey(array_keys($items))
            ->orderBy('name')
            ->get();

        foreach (array_diff(array_keys($items), $products->modelKeys()) as $missingId) {
            $this->remove($missingId);
        }

        return $products->map(fn (Product $product): array => [
            'product' => $product,
            'qty_kg' => $items[$product->id],
            'subtotal' => $product->price_per_kg * $items[$product->id],
            'problem' => $product->orderQuantityProblem($items[$product->id]),
        ]);
    }

    /**
     * Total harga barang (belum termasuk ongkir).
     *
     * @param  Collection<int, array{subtotal: int}>  $lines
     */
    public static function total(Collection $lines): int
    {
        return (int) $lines->sum('subtotal');
    }

    /**
     * Total berat (kg), untuk memilih kendaraan Lalamove.
     *
     * @param  Collection<int, array{qty_kg: int}>  $lines
     */
    public static function totalKg(Collection $lines): int
    {
        return (int) $lines->sum('qty_kg');
    }
}
