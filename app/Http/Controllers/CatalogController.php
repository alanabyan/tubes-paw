<?php

namespace App\Http\Controllers;

use App\Enums\CoffeeType;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Katalog biji kopi untuk pelanggan tanpa login (PRD C1).
 */
class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $selectedType = CoffeeType::tryFrom((string) $request->query('jenis'));

        $products = Product::query()
            ->active()
            ->withReservedKg()
            ->when($selectedType, fn ($query) => $query->where('type', $selectedType))
            ->orderBy('name')
            ->get()
            // Produk yang masih bisa dipesan tampil lebih dulu.
            ->sortByDesc(fn (Product $product) => $product->canBeOrdered())
            ->values();

        return view('catalog.index', [
            'products' => $products,
            'types' => CoffeeType::cases(),
            'selectedType' => $selectedType,
        ]);
    }

    /**
     * Detail produk dan form jumlah kg (PRD C1, C2). Produk nonaktif tidak bisa dibuka.
     */
    public function show(int $product): View
    {
        $product = Product::query()->active()->withReservedKg()->findOrFail($product);

        return view('catalog.show', [
            'product' => $product,
            'availableKg' => (int) floor($product->availableStockKg()),
        ]);
    }
}
