<?php

namespace App\Http\Controllers;

use App\Actions\CreateVirtualAccount;
use App\Actions\PlaceOrder;
use App\Enums\DeliveryType;
use App\Enums\VirtualAccountBank;
use App\Http\Requests\CheckoutRequest;
use App\Services\Cart;
use App\Services\OrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Checkout tamu tanpa akun (PRD C3, Alur 1).
 */
class CheckoutController extends Controller
{
    public function create(Cart $cart): View|RedirectResponse
    {
        $lines = $cart->lines();

        if ($lines->isEmpty()) {
            return redirect()->route('cart.index');
        }

        if ($lines->contains(fn (array $line): bool => $line['problem'] !== null)) {
            session()->reflash();

            return redirect()->route('cart.index');
        }

        return view('checkout.create', [
            'lines' => $lines,
            'total' => Cart::total($lines),
            'banks' => VirtualAccountBank::cases(),
        ]);
    }

    /**
     * Buat pesanan, lalu langsung buat VA. Bila VA gagal, pesanan tetap ada dan
     * pelanggan bisa mencoba lagi dari halaman pesanan.
     */
    public function store(
        CheckoutRequest $request,
        Cart $cart,
        OrderAccess $access,
        PlaceOrder $placeOrder,
        CreateVirtualAccount $createVirtualAccount,
    ): RedirectResponse {
        $order = $placeOrder->handle(
            $request->customer(),
            DeliveryType::from($request->string('delivery_type')->value()),
            $cart->raw(),
            $request->integer('expected_total'),
        );

        $cart->clear();
        $access->grant($order->code);

        try {
            $createVirtualAccount->handle($order, $request->enum('bank', VirtualAccountBank::class));
        } catch (ValidationException $exception) {
            return redirect()->route('orders.show', $order->code)->withErrors($exception->errors());
        }

        return redirect()->route('orders.show', $order->code)
            ->with('status', 'Pesanan berhasil dibuat. Silakan bayar lewat Virtual Account di bawah.');
    }
}
