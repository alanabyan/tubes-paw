<?php

namespace App\Http\Controllers\Owner;

use App\Enums\RestockStatus;
use App\Enums\SalesPeriod;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Services\SalesReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard owner: grafik penjualan (PRD O2), pengajuan restok yang menunggu, dan stok semua produk.
     */
    public function __invoke(Request $request, SalesReport $salesReport): View
    {
        $period = $request->enum('periode', SalesPeriod::class) ?? SalesPeriod::Daily;
        $products = Product::query()->orderBy('name')->get();
        $selectedProduct = $products->firstWhere('id', $request->integer('produk'));

        return view('owner.dashboard', [
            'pendingRestockCount' => RestockRequest::query()->where('status', RestockStatus::Pending)->count(),
            'products' => $products,
            'periods' => SalesPeriod::cases(),
            'selectedProduct' => $selectedProduct,
            'report' => $salesReport->build($period, $selectedProduct),
        ]);
    }
}
