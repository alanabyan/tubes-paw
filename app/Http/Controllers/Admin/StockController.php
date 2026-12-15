<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ApplyStockMovement;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustStockRequest;
use App\Models\Product;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Number;
use Illuminate\View\View;

/**
 * Riwayat mutasi stok dan penyesuaian stok manual per produk (PRD A1, Aturan 4).
 *
 * Penyesuaian tetap lewat ApplyStockMovement supaya tercatat di
 * stock_movements dan alert stok menipis ikut diselaraskan.
 */
class StockController extends Controller
{
    public function show(int $product): View
    {
        $product = Product::query()->withReservedKg()->findOrFail($product);

        return view('admin.products.stock', [
            'product' => $product,
            'reservedKg' => (float) ($product->reserved_kg ?? 0),
            'movements' => $product->stockMovements()->with('user')->latest('id')->paginate(25),
        ]);
    }

    public function adjust(AdjustStockRequest $request, Product $product, ApplyStockMovement $applyStockMovement): RedirectResponse
    {
        $qtyKg = $request->signedQtyKg();

        try {
            $applyStockMovement->handle(
                $product,
                $qtyKg,
                StockMovementType::Adjustment,
                $request->user(),
                $request->string('note')->value(),
            );
        } catch (DomainException) {
            return back()->withInput()->withErrors([
                'qty_kg' => 'Stok tidak boleh minus. Stok saat ini '.Number::format((float) $product->fresh()->stock_kg, maxPrecision: 2, locale: 'id').' kg.',
            ]);
        }

        return redirect()->route('admin.products.stock', $product)->with('status', sprintf(
            'Stok %s %s %s kg.',
            $product->name,
            $qtyKg > 0 ? 'ditambah' : 'dikurangi',
            Number::format(abs($qtyKg), maxPrecision: 2, locale: 'id'),
        ));
    }
}
