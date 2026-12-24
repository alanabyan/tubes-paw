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
use App\Services\PanelWorkCounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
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
    /**
     * `?product=` memilih produk di form, dipakai tautan "Ajukan restok" di Dashboard.
     */
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->limit(100, '')->value();

        return view('admin.restocks.index', [
            'incoming' => RestockRequest::query()
                ->with(['product', 'supplier', 'requestedBy', 'approvedBy'])
                ->where('status', RestockStatus::Approved)
                ->oldest('id')
                ->get(),
            'restocks' => RestockRequest::query()
                ->with(['product', 'supplier', 'requestedBy', 'approvedBy'])
                ->whereNot('status', RestockStatus::Approved)
                ->when($search !== '', fn (Builder $query) => $query->whereHas('product', fn (Builder $product) => $product->search($search)))
                ->orderByRaw('case status when ? then 0 else 1 end', [RestockStatus::Pending->value])
                ->latest('id')
                ->paginate(10)
                ->withQueryString()
                ->fragment('pengajuan'),
            'search' => $search,
            'products' => Product::query()
                ->with(['restockRequests' => fn (Relation $query) => $query->whereIn('status', PanelWorkCounts::RUNNING_RESTOCK_STATUSES)])
                ->orderBy('name')
                ->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'selectedProductId' => $request->integer('product') ?: null,
        ]);
    }

    /**
     * Form pengajuan sekarang ada di halaman Restok; alamat lama tetap diarahkan ke sana.
     */
    public function create(Request $request): RedirectResponse
    {
        return redirect()->to(route('admin.restocks.index', $request->only('product')).'#ajukan');
    }

    public function store(RestockRequestForm $request, SubmitRestockRequest $submitRestockRequest): RedirectResponse
    {
        try {
            $restock = $submitRestockRequest->handle(
                Product::findOrFail($request->integer('product_id')),
                Supplier::findOrFail($request->integer('supplier_id')),
                (float) $request->input('requested_kg'),
                $request->user(),
            );
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($request->formUrl());
        }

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
