<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard admin: ringkasan stok semua produk.
     */
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }
}
