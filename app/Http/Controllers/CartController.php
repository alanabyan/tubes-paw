<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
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

    public function update(UpdateCartItemRequest $request, Cart $cart, int $product): RedirectResponse
    {
        abort_unless($cart->quantityOf($product) > 0, 404);

        $cart->set($product, $request->integer('qty_kg'));

        return redirect()->route('cart.index')->with('status', 'Jumlah diperbarui.');
    }

    public function destroy(Cart $cart, int $product): RedirectResponse
    {
        $cart->remove($product);

        return redirect()->route('cart.index')->with('status', 'Produk dihapus dari keranjang.');
    }
}
