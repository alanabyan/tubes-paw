<?php

namespace App\Services;

use App\Enums\SalesPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor data penjualan ke CSV yang langsung terbuka rapi di Excel berbahasa Indonesia:
 * pemisah titik koma, desimal koma, dan BOM UTF-8 agar huruf tidak rusak.
 */
class SalesCsv
{
    private const DELIMITER = ';';

    /**
     * @param  array{
     *     period: SalesPeriod,
     *     buckets: list<array{label: string, start: string, revenue: int, kg: float, orders: int}>,
     *     products: list<array{id: int, name: string, revenue: int, kg: float}>,
     *     totals: array{revenue: int, kg: float, orders: int}
     * }  $report  Hasil SalesReport::build().
     */
    public function download(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            [$dateHeading, $dateFormat] = match ($report['period']) {
                SalesPeriod::Daily => ['Tanggal', 'j F Y'],
                SalesPeriod::Weekly => ['Minggu mulai', 'j F Y'],
                SalesPeriod::Monthly => ['Bulan', 'F Y'],
            };

            $this->row($output, [$dateHeading, 'Pesanan lunas', 'Terjual (kg)', 'Omzet barang (Rp)']);
            foreach ($report['buckets'] as $bucket) {
                $this->row($output, [
                    Carbon::parse($bucket['start'])->translatedFormat($dateFormat),
                    $bucket['orders'],
                    $this->kg($bucket['kg']),
                    $bucket['revenue'],
                ]);
            }
            $this->row($output, ['Total', $report['totals']['orders'], $this->kg($report['totals']['kg']), $report['totals']['revenue']]);

            $this->row($output, []);
            $this->row($output, ['Produk', 'Terjual (kg)', 'Omzet barang (Rp)']);
            foreach ($report['products'] as $product) {
                $this->row($output, [$product['name'], $this->kg($product['kg']), $product['revenue']]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $output
     * @param  list<string|int|float>  $values
     */
    private function row($output, array $values): void
    {
        fputcsv($output, $values, self::DELIMITER, '"', '');
    }

    private function kg(float $value): string
    {
        return Number::format($value, maxPrecision: 2, locale: 'id');
    }
}
