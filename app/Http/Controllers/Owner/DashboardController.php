<?php

namespace App\Http\Controllers\Owner;

use App\Enums\RestockStatus;
use App\Enums\SalesPeriod;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Services\SalesReport;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Banyaknya pengajuan restok yang tampil di dashboard; sisanya di halaman Persetujuan restok.
     */
    private const RESTOCKS_SHOWN = 3;

    /**
     * Dashboard owner: grafik penjualan (PRD O2), penjualan dan stok semua produk (PRD O1),
     * serta pengajuan restok yang menunggu.
     */
    public function __invoke(Request $request, SalesReport $salesReport): View
    {
        $period = $request->enum('periode', SalesPeriod::class) ?? SalesPeriod::Daily;
        $products = Product::query()->orderBy('name')->get();
        $selectedProduct = $products->firstWhere('id', $request->integer('produk'));

        $report = $salesReport->build($period, $selectedProduct);
        // Tabel produk selalu membandingkan semua produk, juga saat grafiknya disaring.
        $allSales = $selectedProduct ? $salesReport->build($period) : $report;

        $pendingRestocks = RestockRequest::query()
            ->with('product')
            ->where('status', RestockStatus::Pending)
            ->oldest('id')
            ->get();

        return view('owner.dashboard', [
            'pendingRestockCount' => $pendingRestocks->count(),
            'pendingRestocks' => $pendingRestocks->take(self::RESTOCKS_SHOWN),
            'products' => $products,
            'periods' => SalesPeriod::cases(),
            'selectedProduct' => $selectedProduct,
            'report' => $report,
            'productSales' => self::productSales($products, $allSales),
        ]);
    }

    /**
     * Semua produk dengan penjualannya, dari omzet terbesar; yang belum terjual di bawah menurut nama.
     *
     * @param  Collection<int, Product>  $products
     * @param  array{products: list<array{id: int, name: string, revenue: int, kg: float}>, totals: array{revenue: int, kg: float, orders: int}}  $report
     * @return Collection<int, array{product: Product, kg: float, revenue: int, share: float}>
     */
    private static function productSales(Collection $products, array $report): Collection
    {
        $salesById = array_column($report['products'], null, 'id');
        $totalRevenue = max(1, $report['totals']['revenue']);

        return $products
            ->map(fn (Product $product): array => [
                'product' => $product,
                'kg' => $salesById[$product->id]['kg'] ?? 0.0,
                'revenue' => $salesById[$product->id]['revenue'] ?? 0,
                'share' => ($salesById[$product->id]['revenue'] ?? 0) / $totalRevenue,
            ])
            ->toBase()
            ->sortByDesc('revenue')
            ->values();
    }
}
