<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BookCourier;
use App\Actions\MarkOrderPickedUp;
use App\Actions\MarkOrderReadyForPickup;
use App\Actions\MarkOrderRefunded;
use App\Actions\QuoteCourier;
use App\Actions\SendOrderEmail;
use App\Actions\SyncPaymentStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Enums\OrderTab;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PickUpOrderRequest;
use App\Mail\OrderReadyForPickupMail;
use App\Models\Order;
use App\Services\OrderProgress;
use App\Services\PaymentReceipt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\View\View;

/**
 * Daftar dan detail pesanan untuk admin: serah terima ambil di tempat (PRD A10)
 * dan pemesanan kurir Lalamove (PRD A5, Alur 2).
 */
class OrderController extends Controller
{
    /**
     * Quotation kurir yang sedang dilihat admin disimpan di session per pesanan.
     */
    private const COURIER_QUOTE_SESSION = 'courier_quotes';

    public function index(Request $request): View
    {
        $tab = $request->enum('tab', OrderTab::class) ?? OrderTab::All;
        $status = $request->enum('status', OrderStatus::class);
        $deliveryType = $request->enum('tipe', DeliveryType::class);
        $search = trim($request->string('q')->value());

        return view('admin.orders.index', [
            'orders' => Order::query()
                ->with(['delivery', 'items.product'])
                ->tap(fn (Builder $query) => $tab->apply($query))
                ->when($status, fn (Builder $query, OrderStatus $status) => $query->where('status', $status))
                ->when($deliveryType, fn (Builder $query, DeliveryType $type) => $query->where('delivery_type', $type))
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->whereLike('code', "%{$search}%")
                            ->orWhereLike('customer_name', "%{$search}%")
                            ->orWhereLike('phone', "%{$search}%");
                    });
                })
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'tab' => $tab,
            'tabCounts' => $this->tabCounts(),
            'filters' => ['status' => $status, 'tipe' => $deliveryType, 'q' => $search],
        ]);
    }

    /**
     * Jumlah pesanan per tab yang masih berjalan, diambil dengan satu query.
     *
     * @return array<string, int>
     */
    private function tabCounts(): array
    {
        $counts = DB::query();

        foreach (OrderTab::counted() as $tab) {
            $counts->selectSub(Order::query()->tap(fn (Builder $query) => $tab->apply($query))->selectRaw('count(*)'), $tab->value);
        }

        return array_map(intval(...), (array) $counts->first());
    }

    public function show(Request $request, Order $order, SyncPaymentStatus $syncPaymentStatus): View
    {
        // Sama seperti halaman pelanggan: cadangan bila webhook Midtrans belum masuk.
        $syncPaymentStatus->handle($order);

        $order->refresh()->load([
            'items.product',
            'delivery.bookedBy',
            'delivery.trackingLogs' => fn ($query) => $query->latest('logged_at')->latest('id'),
            'handledBy',
            'paidPayment',
            'payments' => fn ($query) => $query->latest('id'),
        ]);

        return view('admin.orders.show', [
            'courierQuote' => $this->courierQuote($request, $order),
            'order' => $order,
            'steps' => (new OrderProgress($order))->steps(),
        ]);
    }

    /**
     * Unduh bukti bayar (PDF) pesanan, sama dengan yang diterima pelanggan.
     */
    public function receipt(Order $order, PaymentReceipt $paymentReceipt): Response
    {
        return $paymentReceipt->download($order);
    }

    public function markReady(
        Order $order,
        MarkOrderReadyForPickup $markOrderReadyForPickup,
        SendOrderEmail $sendOrderEmail,
    ): RedirectResponse {
        $order = $markOrderReadyForPickup->handle($order);
        $redirect = redirect()->route('admin.orders.show', $order);
        $status = "Pesanan {$order->code} ditandai siap diambil.";

        if (! $sendOrderEmail->handle($order, new OrderReadyForPickupMail($order))) {
            return $redirect->with('status', $status)->withErrors(['order' => $this->emailFailedMessage($order)]);
        }

        return $redirect->with('status', "{$status} Email pemberitahuan dikirim ke {$order->email}.");
    }

    /**
     * Kirim ulang email "siap diambil", misalnya karena pengiriman pertama gagal.
     */
    public function resendReadyEmail(Order $order, SendOrderEmail $sendOrderEmail): RedirectResponse
    {
        $redirect = redirect()->route('admin.orders.show', $order);

        if ($order->status !== OrderStatus::ReadyForPickup) {
            return $redirect->withErrors(['order' => 'Email hanya bisa dikirim ulang selama pesanan menunggu diambil.']);
        }

        if (! $sendOrderEmail->handle($order, new OrderReadyForPickupMail($order))) {
            return $redirect->withErrors(['order' => $this->emailFailedMessage($order)]);
        }

        return $redirect->with('status', "Email siap diambil dikirim ulang ke {$order->email}.");
    }

    private function emailFailedMessage(Order $order): string
    {
        return "Email ke {$order->email} belum terkirim. Coba kirim ulang, atau kabari pelanggan lewat nomor {$order->phone}.";
    }

    public function markPickedUp(PickUpOrderRequest $request, Order $order, MarkOrderPickedUp $markOrderPickedUp): RedirectResponse
    {
        $markOrderPickedUp->handle(
            $order,
            $request->string('code')->value(),
            $request->string('contact')->value(),
            $request->user(),
        );

        return redirect()->route('admin.orders.show', $order)
            ->with('status', "Pesanan {$order->code} sudah diserahkan ke pengambil.");
    }

    /**
     * Catat bahwa dana sudah dikembalikan manual lewat dashboard Midtrans (Aturan 19).
     */
    public function markRefunded(Request $request, Order $order, MarkOrderRefunded $markOrderRefunded): RedirectResponse
    {
        $markOrderRefunded->handle($order, $request->user());

        return redirect()->route('admin.orders.show', $order)
            ->with('status', "Pesanan {$order->code} dicatat sudah dikembalikan dananya.");
    }

    /**
     * Langkah 1: ambil ongkir aktual dari Lalamove untuk dibandingkan dengan yang dibayar pelanggan.
     */
    public function quoteCourier(Request $request, Order $order, QuoteCourier $quoteCourier): RedirectResponse
    {
        $request->session()->put($this->courierQuoteKey($order), $quoteCourier->handle($order));

        return redirect()->route('admin.orders.show', $order);
    }

    /**
     * Langkah 2: admin mengonfirmasi, kurir dipesan memakai quotation tadi.
     */
    public function bookCourier(Request $request, Order $order, BookCourier $bookCourier): RedirectResponse
    {
        $delivery = $bookCourier->handle($order, $request->session()->get($this->courierQuoteKey($order)), $request->user());

        $request->session()->forget($this->courierQuoteKey($order));

        return redirect()->route('admin.orders.show', $order)->with('status', sprintf(
            'Kurir Lalamove dipesan (biaya %s). Lalamove sedang mencarikan driver.',
            Number::currency($delivery->fee, in: 'IDR', locale: 'id', precision: 0),
        ));
    }

    /**
     * @return array{quotation_id: string, fee: int, expires_at: string, stop_ids: list<string>}|null
     */
    private function courierQuote(Request $request, Order $order): ?array
    {
        $quote = $request->session()->get($this->courierQuoteKey($order));

        return $quote && Carbon::parse($quote['expires_at'])->isFuture() ? $quote : null;
    }

    private function courierQuoteKey(Order $order): string
    {
        return self::COURIER_QUOTE_SESSION.'.'.$order->code;
    }
}
