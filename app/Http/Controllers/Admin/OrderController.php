<?php

namespace App\Http\Controllers\Admin;

use App\Actions\MarkOrderPickedUp;
use App\Actions\MarkOrderReadyForPickup;
use App\Actions\SyncPaymentStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PickUpOrderRequest;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar dan detail pesanan untuk admin, termasuk serah terima ambil di tempat (PRD A10, /admin/pesanan).
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->enum('status', OrderStatus::class);
        $deliveryType = $request->enum('tipe', DeliveryType::class);
        $search = trim($request->string('q')->value());

        return view('admin.orders.index', [
            'orders' => Order::query()
                ->with('delivery')
                ->withSum('items as total_kg', 'qty_kg')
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
            'statuses' => OrderStatus::cases(),
            'deliveryTypes' => DeliveryType::cases(),
            'filters' => ['status' => $status, 'tipe' => $deliveryType, 'q' => $search],
        ]);
    }

    public function show(Order $order, SyncPaymentStatus $syncPaymentStatus): View
    {
        // Sama seperti halaman pelanggan: cadangan bila webhook Midtrans belum masuk.
        $syncPaymentStatus->handle($order);

        return view('admin.orders.show', [
            'order' => $order->refresh()->load([
                'items.product',
                'delivery',
                'handledBy',
                'payments' => fn ($query) => $query->latest('id'),
            ]),
        ]);
    }

    public function markReady(Order $order, MarkOrderReadyForPickup $markOrderReadyForPickup): RedirectResponse
    {
        $markOrderReadyForPickup->handle($order);

        return redirect()->route('admin.orders.show', $order)
            ->with('status', "Pesanan {$order->code} ditandai siap diambil. Pelanggan bisa melihatnya di halaman pesanan.");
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
}
