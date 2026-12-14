<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockAlertStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard admin: alert stok menipis yang masih aktif dan ringkasan stok semua produk.
     */
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'openAlerts' => StockAlert::query()
                ->with('product')
                ->where('status', StockAlertStatus::Open)
                ->oldest()
                ->get(),
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }
}
