<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard owner: ringkasan stok semua produk.
     */
    public function __invoke(): View
    {
        return view('owner.dashboard', [
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }
}
