<?php

namespace App\Http\Controllers;

use App\Actions\CancelVirtualAccount;
use App\Actions\CreateVirtualAccount;
use App\Actions\SyncPaymentStatus;
use App\Enums\VirtualAccountBank;
use App\Http\Requests\PayOrderRequest;
use App\Models\Order;
use App\Services\OrderAccess;
use App\Services\PaymentReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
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
            'paidPayment',
            'delivery.trackingLogs' => fn ($query) => $query->latest('logged_at')->latest('id'),
        ]);

        return view('orders.show', [
            'order' => $order,
            'payment' => $order->activePayment,
            'banks' => VirtualAccountBank::cases(),
        ]);
    }

    /**
     * Halaman lacak pengiriman Lalamove (desain Figma P6), hanya setelah kurir dipesan.
     */
    public function tracking(OrderAccess $access, string $code): View|RedirectResponse
    {
        if (! $access->allows($code)) {
            return redirect()->route('orders.track', ['kode' => $code]);
        }

        $order = Order::query()
            ->where('code', $code)
            ->with([
                'items.product',
                'delivery.trackingLogs' => fn ($query) => $query->latest('logged_at')->latest('id'),
            ])
            ->firstOrFail();

        if ($order->delivery?->lalamove_order_id === null) {
            return redirect()->route('orders.show', $order->code);
        }

        return view('orders.tracking', ['order' => $order, 'delivery' => $order->delivery]);
    }

    /**
     * Status pesanan untuk pengecekan otomatis dari halaman pesanan (JavaScript).
     *
     * Status dibaca dari database (diisi webhook Midtrans). Bila webhook belum
     * masuk, SyncPaymentStatus bertanya ke Midtrans, dibatasi sekali per 15 detik.
     */
    public function status(OrderAccess $access, SyncPaymentStatus $syncPaymentStatus, string $code): JsonResponse
    {
        abort_unless($access->allows($code), 403);

        $order = Order::query()->where('code', $code)->firstOrFail();

        $syncPaymentStatus->handle($order);

        return response()->json(['status' => $order->refresh()->status->value]);
    }

    /**
     * Unduh bukti bayar (PDF) untuk pesanan yang sudah lunas.
     */
    public function receipt(OrderAccess $access, PaymentReceipt $paymentReceipt, string $code): Response|RedirectResponse
    {
        if (! $access->allows($code)) {
            return redirect()->route('orders.track', ['kode' => $code]);
        }

        return $paymentReceipt->download(Order::query()->where('code', $code)->firstOrFail());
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

    /**
     * Tutup VA aktif lalu kembali ke halaman pesanan untuk memilih bank lain.
     */
    public function changeBank(OrderAccess $access, CancelVirtualAccount $cancelVirtualAccount, string $code): RedirectResponse
    {
        if (! $access->allows($code)) {
            return redirect()->route('orders.track', ['kode' => $code]);
        }

        $order = Order::query()->where('code', $code)->firstOrFail();

        $cancelledPayment = $cancelVirtualAccount->handle($order);

        $redirect = redirect()->route('orders.show', $order->code);

        return $cancelledPayment
            ? $redirect->with('status', 'VA '.$cancelledPayment->bank->label().' dibatalkan. Pilih bank lain untuk membuat nomor VA baru.')
            : $redirect;
    }
}
