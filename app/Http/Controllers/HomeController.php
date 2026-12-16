<?php

namespace App\Http\Controllers;

use App\Enums\CoffeeType;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Beranda pelanggan: hero, empat biji kopi pilihan, cara ambil, dan cek pesanan.
 */
class HomeController extends Controller
{
    private const FEATURED_COUNT = 4;

    public function __invoke(Request $request): View
    {
        $selectedType = CoffeeType::tryFrom((string) $request->query('jenis'));

        $products = Product::query()
            ->active()
            ->withReservedKg()
            ->when($selectedType, fn ($query) => $query->where('type', $selectedType))
            ->orderBy('name')
            ->get()
            // Produk yang masih bisa dipesan dan punya foto tampil lebih dulu.
            ->sortByDesc(fn (Product $product): array => [$product->canBeOrdered(), $product->image_path !== null])
            ->take(self::FEATURED_COUNT)
            ->values();

        return view('home', [
            'products' => $products,
            'types' => CoffeeType::cases(),
            'selectedType' => $selectedType,
        ]);
    }
}
