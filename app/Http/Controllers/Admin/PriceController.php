<?php

namespace App\Http\Controllers\Admin;

use App\Actions\UpdateProductPrice;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePriceRequest;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Illuminate\View\View;

/**
 * Ubah harga per kg dan lihat riwayat harga (PRD A9, Alur 4, /admin/harga).
 */
class PriceController extends Controller
{
    public function index(Request $request): View
    {
        $filteredProductId = $request->integer('produk') ?: null;

        // Harga sebelumnya dihitung dengan window function supaya tetap benar walau beda halaman.
        $history = ProductPrice::query()
            ->fromSub(
                ProductPrice::query()->select('product_prices.*')->selectRaw(
                    'lag(price_per_kg) over (partition by product_id order by effective_from, id) as previous_price'
                ),
                'product_prices',
            )
            ->with(['product', 'changedBy'])
            ->when($filteredProductId, fn ($query, int $productId) => $query->where('product_id', $productId))
            ->latest('effective_from')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.prices.index', [
            'products' => Product::query()->orderBy('name')->get(),
            'history' => $history,
            'filteredProductId' => $filteredProductId,
        ]);
    }

    public function update(UpdatePriceRequest $request, Product $product, UpdateProductPrice $updateProductPrice): RedirectResponse
    {
        $oldPrice = $product->price_per_kg;
        $newPrice = $request->integer('price_per_kg');

        $updateProductPrice->handle($product, $newPrice, $request->user());

        $format = fn (int $price): string => Number::currency($price, in: 'IDR', locale: 'id', precision: 0);

        return redirect()->route('admin.prices.index', $request->only('produk'))->with('status', $oldPrice === $newPrice
            ? "Harga {$product->name} tetap {$format($newPrice)}/kg, tidak ada perubahan."
            : "Harga {$product->name} diubah dari {$format($oldPrice)} menjadi {$format($newPrice)} per kg. Pesanan yang sudah dibuat tetap memakai harga lama.");
    }
}
