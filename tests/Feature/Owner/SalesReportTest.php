<?php

namespace Tests\Feature\Owner;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SalesPeriod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\SalesReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    private Product $gayo;

    private Product $robusta;

    protected function setUp(): void
    {
        parent::setUp();

        // Selasa, 15 Desember 2026 pukul 14.00 WIB.
        Carbon::setTestNow(Carbon::parse('2026-12-15 14:00:00', 'Asia/Jakarta'));

        $this->gayo = Product::factory()->create(['name' => 'Arabika Gayo']);
        $this->robusta = Product::factory()->create(['name' => 'Robusta Lampung']);
    }

    public function test_daily_report_groups_paid_items_by_payment_day(): void
    {
        $this->sale('2026-12-15 09:00:00', [[$this->gayo, 60, 9_000_000]]);
        $this->sale('2026-12-15 11:00:00', [[$this->gayo, 50, 7_500_000], [$this->robusta, 100, 9_000_000]]);
        $this->sale('2026-12-14 23:30:00', [[$this->robusta, 50, 4_500_000]]);

        $report = app(SalesReport::class)->build(SalesPeriod::Daily);

        $this->assertCount(30, $report['buckets']);
        $this->assertSame('2026-11-16', $report['buckets'][0]['start']);

        $today = $report['buckets'][29];
        $this->assertSame('15 Des', $today['label']);
        $this->assertSame(25_500_000, $today['revenue']);
        $this->assertSame(210.0, $today['kg']);
        $this->assertSame(2, $today['orders']);

        $yesterday = $report['buckets'][28];
        $this->assertSame(4_500_000, $yesterday['revenue']);
        $this->assertSame(1, $yesterday['orders']);

        $this->assertSame(['revenue' => 30_000_000, 'kg' => 260.0, 'orders' => 3], $report['totals']);
    }

    public function test_only_sold_orders_count_and_delivery_fee_is_excluded(): void
    {
        $this->sale('2026-12-15 09:00:00', [[$this->gayo, 60, 9_000_000]], status: OrderStatus::Delivered, deliveryFee: 77_600);
        $this->sale('2026-12-15 09:00:00', [[$this->gayo, 50, 7_500_000]], status: OrderStatus::PickedUp);

        foreach ([OrderStatus::PendingPayment, OrderStatus::Expired, OrderStatus::Failed, OrderStatus::NeedsRefund] as $status) {
            $this->sale('2026-12-15 10:00:00', [[$this->gayo, 100, 15_000_000]], status: $status);
        }

        $unpaid = Order::factory()->paid()->create();
        OrderItem::factory()->for($unpaid)->for($this->gayo)->create(['qty_kg' => 70, 'subtotal' => 10_500_000]);

        $report = app(SalesReport::class)->build(SalesPeriod::Daily);

        $this->assertSame(['revenue' => 16_500_000, 'kg' => 110.0, 'orders' => 2], $report['totals']);
    }

    public function test_sales_before_the_range_are_left_out(): void
    {
        $this->sale('2026-11-15 23:59:00', [[$this->gayo, 60, 9_000_000]]);
        $this->sale('2026-11-16 00:00:00', [[$this->gayo, 50, 7_500_000]]);

        $report = app(SalesReport::class)->build(SalesPeriod::Daily);

        $this->assertSame(7_500_000, $report['totals']['revenue']);
        $this->assertSame(7_500_000, $report['buckets'][0]['revenue']);
    }

    public function test_weekly_and_monthly_grouping(): void
    {
        $this->sale('2026-12-14 08:00:00', [[$this->gayo, 50, 7_500_000]]);
        $this->sale('2026-12-13 20:00:00', [[$this->gayo, 50, 7_500_000]]);
        $this->sale('2026-11-03 10:00:00', [[$this->robusta, 100, 9_000_000]]);

        $weekly = app(SalesReport::class)->build(SalesPeriod::Weekly);
        $this->assertCount(12, $weekly['buckets']);
        $this->assertSame('2026-12-14', $weekly['buckets'][11]['start']);
        $this->assertSame('Mg 14 Des', $weekly['buckets'][11]['label']);
        $this->assertSame(7_500_000, $weekly['buckets'][11]['revenue']);
        $this->assertSame(7_500_000, $weekly['buckets'][10]['revenue']);

        $monthly = app(SalesReport::class)->build(SalesPeriod::Monthly);
        $this->assertCount(12, $monthly['buckets']);
        $this->assertSame('2026-01-01', $monthly['buckets'][0]['start']);
        $this->assertSame('Des 2026', $monthly['buckets'][11]['label']);
        $this->assertSame(15_000_000, $monthly['buckets'][11]['revenue']);
        $this->assertSame(9_000_000, $monthly['buckets'][10]['revenue']);
    }

    public function test_report_per_product(): void
    {
        $this->sale('2026-12-15 09:00:00', [[$this->gayo, 60, 9_000_000], [$this->robusta, 200, 18_000_000]]);

        $all = app(SalesReport::class)->build(SalesPeriod::Daily);
        $this->assertSame([
            ['id' => $this->robusta->id, 'name' => 'Robusta Lampung', 'revenue' => 18_000_000, 'kg' => 200.0],
            ['id' => $this->gayo->id, 'name' => 'Arabika Gayo', 'revenue' => 9_000_000, 'kg' => 60.0],
        ], $all['products']);

        $onlyGayo = app(SalesReport::class)->build(SalesPeriod::Daily, $this->gayo);
        $this->assertSame(['revenue' => 9_000_000, 'kg' => 60.0, 'orders' => 1], $onlyGayo['totals']);
    }

    public function test_owner_dashboard_shows_sales_charts_and_table(): void
    {
        $this->sale('2026-12-15 09:00:00', [[$this->gayo, 60, 9_000_000], [$this->robusta, 200, 18_000_000]]);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Penjualan')
            ->assertSeeInOrder(['Omzet barang', '27.000.000', 'hari ini', 'terjual', '260 kg', 'pesanan lunas', '1'])
            ->assertSee('data-sales-chart', false)
            ->assertSee('Lihat angka lengkap')
            ->assertSeeInOrder(['data-product-sales', 'Robusta Lampung', '67%', '200 kg', 'Arabika Gayo', '33%', '60 kg'], false);
    }

    public function test_owner_can_filter_by_period_and_product(): void
    {
        $this->sale('2026-12-15 09:00:00', [[$this->gayo, 60, 9_000_000], [$this->robusta, 200, 18_000_000]]);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard', ['periode' => 'bulanan', 'produk' => $this->gayo->id]))
            ->assertOk()
            ->assertSee('<option value="bulanan" selected>', false)
            ->assertSee('omzet per bulan')
            ->assertSeeInOrder(['Omzet Arabika Gayo', '9.000.000', 'bulan ini'])
            // Tabel produk tetap membandingkan semua produk.
            ->assertSeeInOrder(['data-product-sales', 'Robusta Lampung', '67%', 'Arabika Gayo', '33%'], false);

        $this->get(route('owner.dashboard', ['periode' => 'bukan-periode']))
            ->assertOk()
            ->assertSee('<option value="harian" selected>', false);
    }

    public function test_product_table_shows_stock_of_every_product(): void
    {
        $this->sale('2026-12-15 09:00:00', [[$this->robusta, 200, 18_000_000]]);
        $this->gayo->forceFill(['stock_kg' => 120, 'min_stock_kg' => 150])->save();
        $this->robusta->forceFill(['stock_kg' => 2000, 'min_stock_kg' => 300])->save();
        Product::factory()->create(['name' => 'Bajawa Lama', 'is_active' => false, 'stock_kg' => 5, 'min_stock_kg' => 0]);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'data-product-sales',
                'Robusta Lampung', '100%', '2.000 kg', 'batas 300 kg',
                'Arabika Gayo', '0%', '120 kg', 'Menipis, batas 150 kg',
                'Bajawa Lama', 'nonaktif', '5 kg',
            ], false);
    }

    public function test_owner_exports_the_filtered_sales_as_csv(): void
    {
        $this->sale('2026-12-15 09:00:00', [[$this->gayo, 60, 9_000_000], [$this->robusta, 200, 18_000_000]]);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.sales.export', ['periode' => 'bulanan', 'produk' => $this->gayo->id]))
            ->assertOk()
            ->assertDownload('penjualan-fakoe-kopi-bulanan-arabika-gayo-2026-01-01-sampai-2026-12-15.csv');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Bulan;"Pesanan lunas"', $csv);
        $this->assertStringContainsString('"Desember 2026";1;60;9000000', $csv);
        $this->assertStringContainsString('Total;1;60;9000000', $csv);
        $this->assertStringNotContainsString('Robusta Lampung', $csv);
    }

    public function test_admin_cannot_export_owner_sales(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('owner.sales.export'))
            ->assertForbidden();
    }

    public function test_empty_state_when_there_are_no_sales(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada penjualan lunas pada periode ini.')
            ->assertDontSee('data-sales-chart', false);
    }

    public function test_admin_cannot_open_owner_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('owner.dashboard'))
            ->assertForbidden();
    }

    /**
     * @param  list<array{0: Product, 1: int, 2: int}>  $items  [produk, kg, subtotal]
     */
    private function sale(string $paidAtWib, array $items, OrderStatus $status = OrderStatus::Paid, int $deliveryFee = 0): Order
    {
        $subtotal = array_sum(array_column($items, 2));
        $order = Order::factory()->create([
            'status' => $status,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
        ]);

        foreach ($items as [$product, $kg, $lineTotal]) {
            OrderItem::factory()->for($order)->for($product)->create([
                'qty_kg' => $kg,
                'price_per_kg' => intdiv($lineTotal, $kg),
                'subtotal' => $lineTotal,
            ]);
        }

        Payment::factory()->for($order)->create([
            'status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse($paidAtWib, 'Asia/Jakarta'),
        ]);

        return $order;
    }
}
