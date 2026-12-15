<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReceiveRestock;
use App\Actions\SubmitRestockRequest;
use App\Enums\RestockStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReceiveRestockRequest;
use App\Http\Requests\Admin\RestockRequestForm;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pengajuan restok dan pencatatan barang datang oleh admin (PRD A3, A4, Alur 3).
 */
class RestockController extends Controller
{
    public function index(): View
    {
        return view('admin.restocks.index', [
            'restocks' => RestockRequest::query()
                ->with(['product', 'supplier', 'requestedBy', 'approvedBy'])
                ->orderByRaw('case status when ? then 0 when ? then 1 else 2 end', [RestockStatus::Approved->value, RestockStatus::Pending->value])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.restocks.create', [
            'products' => Product::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'selectedProductId' => $request->integer('product') ?: null,
        ]);
    }

    public function store(RestockRequestForm $request, SubmitRestockRequest $submitRestockRequest): RedirectResponse
    {
        $restock = $submitRestockRequest->handle(
            Product::findOrFail($request->integer('product_id')),
            Supplier::findOrFail($request->integer('supplier_id')),
            (float) $request->input('requested_kg'),
            $request->user(),
        );

        return redirect()->route('admin.restocks.index')
            ->with('status', "Pengajuan restok {$restock->product->name} dikirim ke owner untuk disetujui.");
    }

    public function receive(ReceiveRestockRequest $request, RestockRequest $restock, ReceiveRestock $receiveRestock): RedirectResponse
    {
        $receivedKg = (float) $request->input('received_kg');

        try {
            $receiveRestock->handle($restock, $receivedKg, $request->user());
        } catch (ValidationException $exception) {
            throw $exception->errorBag(ReceiveRestockRequest::errorBagFor($restock->id));
        }

        return redirect()->route('admin.restocks.index')->with('status', sprintf(
            'Penerimaan %s kg %s dicatat. Stok sudah bertambah.',
            Number::format($receivedKg, maxPrecision: 2, locale: 'id'),
            $restock->product->name,
        ));
    }
}
