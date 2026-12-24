<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StoreProductPhoto;
use App\Actions\SyncStockAlert;
use App\Actions\UpdateProductPrice;
use App\Enums\CoffeeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * CRUD produk oleh admin (PRD A2). Produk tidak pernah dihapus, hanya dinonaktifkan.
 */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->limit(100, '')->value();
        $products = Product::query()
            ->search($search)
            ->orderBy('type')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'search' => $search,
            'productsByType' => $products->getCollection()->groupBy(fn (Product $product): string => $product->type->label()),
            'stockScale' => Product::stockGaugeScale($products->getCollection()),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['min_order_kg' => 50, 'min_stock_kg' => 0, 'is_active' => true]),
            'types' => CoffeeType::cases(),
        ]);
    }

    public function store(ProductRequest $request, UpdateProductPrice $updatePrice, StoreProductPhoto $storePhoto): RedirectResponse
    {
        $product = DB::transaction(function () use ($request, $updatePrice, $storePhoto): Product {
            $product = Product::create($request->safe()->except('photo'));

            if ($request->hasFile('photo')) {
                $storePhoto->handle($product, $request->file('photo'));
            }

            return $updatePrice->handle($product, $request->integer('price_per_kg'), $request->user());
        });

        return redirect()->route('admin.products.index')
            ->with('status', "Produk {$product->name} ditambahkan. Stok awal 0 kg; tambah stok lewat restok.");
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'types' => CoffeeType::cases(),
            'priceHistory' => $product->prices()->with('changedBy')->latest('effective_from')->limit(10)->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product, UpdateProductPrice $updatePrice, SyncStockAlert $syncStockAlert, StoreProductPhoto $storePhoto): RedirectResponse
    {
        DB::transaction(function () use ($request, $product, $updatePrice, $syncStockAlert, $storePhoto): void {
            $product->update($request->safe()->except(['price_per_kg', 'photo']));

            if ($request->hasFile('photo')) {
                $storePhoto->handle($product, $request->file('photo'));
            }

            $updatePrice->handle($product, $request->integer('price_per_kg'), $request->user());

            // Batas stok minimum bisa berubah, jadi alert stok menipis ikut diselaraskan.
            $syncStockAlert->handle($product);
        });

        return redirect()->route('admin.products.index')
            ->with('status', "Produk {$product->name} diperbarui.");
    }

    /**
     * Aktifkan atau nonaktifkan produk dari daftar.
     */
    public function toggleActive(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('status', $product->is_active
            ? "Produk {$product->name} diaktifkan."
            : "Produk {$product->name} dinonaktifkan dan tidak tampil di katalog.");
    }
}
