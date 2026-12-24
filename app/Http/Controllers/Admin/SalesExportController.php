<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SalesPeriod;
use App\Http\Controllers\Controller;
use App\Services\SalesCsv;
use App\Services\SalesReport;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesExportController extends Controller
{
    /**
     * Unduh penjualan 7 hari terakhir (sama dengan grafik di dashboard admin) sebagai CSV.
     */
    public function __invoke(SalesReport $salesReport, SalesCsv $salesCsv): StreamedResponse
    {
        $report = $salesReport->build(SalesPeriod::Daily, null, DashboardController::SALES_DAYS);

        return $salesCsv->download($report, sprintf(
            'penjualan-fakoe-kopi-%s-sampai-%s.csv',
            $report['from']->toDateString(),
            now()->toDateString(),
        ));
    }
}
