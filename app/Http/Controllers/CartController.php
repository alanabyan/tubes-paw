<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Services\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Number;
use Illuminate\View\View;

/**
 * Keranjang belanja tamu (PRD C2).
 */
class CartController extends Controller
{
    public function index(Cart $cart): View
    {
        $lines = $cart->lines();

        return view('cart.index', [
            'lines' => $lines,
            'total' => Cart::total($lines),
            'hasProblem' => $lines->contains(fn (array $line): bool => $line['problem'] !== null),
        ]);
    }

    public function store(AddToCartRequest $request, Cart $cart): RedirectResponse
    {
        $cart->add($request->integer('product_id'), $request->integer('qty_kg'));

        return redirect()->route('cart.index')->with('status', 'Produk ditambahkan ke keranjang.');
    }

    /**
     * Ubah jumlah. Halaman keranjang mengirim lewat fetch (JSON) saat jumlah diketik,
     * dan lewat form biasa bila JavaScript mati.
     */
    public function update(UpdateCartItemRequest $request, Cart $cart, int $product): RedirectResponse|JsonResponse
    {
        abort_unless($cart->quantityOf($product) > 0, 404);

        $cart->set($product, $request->integer('qty_kg'));

        if ($request->expectsJson()) {
            $lines = $cart->lines();
            $line = $lines->firstWhere('product.id', $product);

            return response()->json([
                'qty_kg' => $line['qty_kg'],
                'subtotal' => self::rupiah($line['subtotal']),
                'total' => self::rupiah(Cart::total($lines)),
                'has_problem' => $lines->contains(fn (array $cartLine): bool => $cartLine['problem'] !== null),
            ]);
        }

        return redirect()->route('cart.index')->with('status', 'Jumlah diperbarui.');
    }

    public function destroy(Cart $cart, int $product): RedirectResponse
    {
        $cart->remove($product);

        return redirect()->route('cart.index')->with('status', 'Produk dihapus dari keranjang.');
    }

    private static function rupiah(int $value): string
    {
        return Number::currency($value, in: 'IDR', locale: 'id', precision: 0);
    }
}
