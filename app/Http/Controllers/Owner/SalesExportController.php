<?php

namespace App\Http\Controllers\Owner;

use App\Enums\SalesPeriod;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\SalesCsv;
use App\Services\SalesReport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesExportController extends Controller
{
    /**
     * Unduh penjualan sebagai CSV, dengan periode dan produk yang sama seperti di dashboard owner.
     */
    public function __invoke(Request $request, SalesReport $salesReport, SalesCsv $salesCsv): StreamedResponse
    {
        $period = $request->enum('periode', SalesPeriod::class) ?? SalesPeriod::Daily;
        $product = Product::query()->find($request->integer('produk'));
        $report = $salesReport->build($period, $product);

        return $salesCsv->download($report, sprintf(
            'penjualan-fakoe-kopi-%s%s-%s-sampai-%s.csv',
            $period->value,
            $product ? '-'.Str::slug($product->name) : '',
            $report['from']->toDateString(),
            now()->toDateString(),
        ));
    }
}
