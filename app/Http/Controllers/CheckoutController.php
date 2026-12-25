<?php

namespace App\Http\Controllers;

use App\Actions\CreateVirtualAccount;
use App\Actions\PlaceOrder;
use App\Actions\QuoteDeliveryFee;
use App\Actions\SendOrderEmail;
use App\Enums\DeliveryType;
use App\Enums\VirtualAccountBank;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\DeliveryQuoteRequest;
use App\Mail\OrderPlacedMail;
use App\Services\Cart;
use App\Services\DeliveryVehicle;
use App\Services\OrderAccess;
use App\Services\ReverseGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Checkout tamu tanpa akun (PRD C3, C4, Alur 1).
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

        $totalKg = Cart::totalKg($lines);
        $serviceType = DeliveryVehicle::for($totalKg);

        return view('checkout.create', [
            'lines' => $lines,
            'total' => Cart::total($lines),
            'totalKg' => $totalKg,
            'vehicleLabel' => $serviceType ? DeliveryVehicle::label($serviceType) : null,
            'maxDeliveryKg' => DeliveryVehicle::maxKg(),
            'banks' => VirtualAccountBank::cases(),
        ]);
    }

    /**
     * Alamat untuk titik di peta, supaya kolom alamat lengkap terisi otomatis.
     */
    public function address(DeliveryQuoteRequest $request, ReverseGeocoder $reverseGeocoder): JsonResponse
    {
        $address = $reverseGeocoder->address(
            (float) $request->input('dropoff_lat'),
            (float) $request->input('dropoff_lng'),
        );

        if ($address === null) {
            return response()->json(['message' => 'Alamat untuk titik ini belum bisa ditemukan. Isi alamat secara manual.'], 502);
        }

        return response()->json(['address' => $address]);
    }

    /**
     * Hitung ongkir untuk titik di peta (dipanggil JavaScript halaman checkout).
     */
    public function quote(DeliveryQuoteRequest $request, Cart $cart, QuoteDeliveryFee $quoteDeliveryFee): JsonResponse
    {
        $lines = $cart->lines();

        if ($lines->isEmpty()) {
            return response()->json(['message' => 'Keranjang masih kosong.'], 422);
        }

        try {
            $quote = $quoteDeliveryFee->handle(
                Cart::totalKg($lines),
                (float) $request->input('dropoff_lat'),
                (float) $request->input('dropoff_lng'),
                $request->address(),
            );
        } catch (ValidationException $exception) {
            return response()->json(['message' => $exception->validator->errors()->first()], 422);
        }

        $subtotal = Cart::total($lines);

        return response()->json([
            'fee' => $quote['fee'],
            'subtotal' => $subtotal,
            'total' => $subtotal + $quote['fee'],
            'vehicle' => DeliveryVehicle::label($quote['service_type']),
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
        QuoteDeliveryFee $quoteDeliveryFee,
        CreateVirtualAccount $createVirtualAccount,
        SendOrderEmail $sendOrderEmail,
    ): RedirectResponse {
        $delivery = null;

        if ($request->wantsDelivery()) {
            // Ongkir dihitung ulang di server; angka dari browser tidak dipercaya.
            $lat = (float) $request->input('dropoff_lat');
            $lng = (float) $request->input('dropoff_lng');
            $address = $request->string('dropoff_address')->value();

            $quote = $quoteDeliveryFee->handle(Cart::totalKg($cart->lines()), $lat, $lng, $address);

            $delivery = [
                'address' => $address,
                'lat' => $lat,
                'lng' => $lng,
                'service_type' => $quote['service_type'],
                'fee' => $quote['fee'],
            ];
        }

        $order = $placeOrder->handle(
            $request->customer(),
            DeliveryType::from($request->string('delivery_type')->value()),
            $cart->raw(),
            $request->integer('expected_total'),
            $delivery,
        );

        $cart->clear();
        $access->grant($order->code);
        $emailSent = $sendOrderEmail->handle($order, new OrderPlacedMail($order));

        try {
            $createVirtualAccount->handle($order, $request->enum('bank', VirtualAccountBank::class));
        } catch (ValidationException $exception) {
            return redirect()->route('orders.show', $order->code)->withErrors($exception->errors());
        }

        return redirect()->route('orders.show', $order->code)
            ->with('status', 'Pesanan berhasil dibuat. Silakan bayar lewat Virtual Account di bawah.'
                .($emailSent ? " Kode pesanan juga kami kirim ke {$order->email}." : ''));
    }
}
