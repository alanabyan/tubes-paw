<?php

namespace App\Http\Controllers;

use App\Actions\CreateVirtualAccount;
use App\Actions\SyncPaymentStatus;
use App\Enums\VirtualAccountBank;
use App\Http\Requests\PayOrderRequest;
use App\Models\Order;
use App\Services\OrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Halaman status pesanan dan Virtual Account milik pelanggan (PRD C5, C6, /pesanan/{code}).
 */
class OrderController extends Controller
{
    public function show(OrderAccess $access, SyncPaymentStatus $syncPaymentStatus, string $code): View|RedirectResponse
    {
        if (! $access->allows($code)) {
            return redirect()->route('orders.track', ['kode' => $code]);
        }

        $order = Order::query()->where('code', $code)->firstOrFail();

        // Cadangan bila webhook Midtrans belum masuk (atau di localhost yang tidak terjangkau webhook).
        $syncPaymentStatus->handle($order);

        $order->refresh()->load([
            'items.product',
            'activePayment',
            'delivery.trackingLogs' => fn ($query) => $query->latest('logged_at')->latest('id'),
        ]);

        return view('orders.show', [
            'order' => $order,
            'payment' => $order->activePayment,
            'banks' => VirtualAccountBank::cases(),
        ]);
    }

    public function pay(PayOrderRequest $request, OrderAccess $access, CreateVirtualAccount $createVirtualAccount, string $code): RedirectResponse
    {
        if (! $access->allows($code)) {
            return redirect()->route('orders.track', ['kode' => $code]);
        }

        $order = Order::query()->where('code', $code)->firstOrFail();

        $createVirtualAccount->handle($order, $request->enum('bank', VirtualAccountBank::class));

        return redirect()->route('orders.show', $order->code)->with('status', 'Virtual Account berhasil dibuat.');
    }
}
