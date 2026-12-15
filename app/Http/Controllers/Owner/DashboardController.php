<?php

namespace App\Http\Controllers\Owner;

use App\Enums\RestockStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RestockRequest;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard owner: ringkasan stok semua produk.
     */
    public function __invoke(): View
    {
        return view('owner.dashboard', [
            'pendingRestockCount' => RestockRequest::query()->where('status', RestockStatus::Pending)->count(),
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }
}
