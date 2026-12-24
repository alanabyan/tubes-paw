<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardSalesTest extends TestCase
{
    use RefreshDatabase;

    private Product $gayo;

    protected function setUp(): void
    {
        parent::setUp();

        // Selasa, 15 Desember 2026 pukul 14.00 WIB.
        Carbon::setTestNow(Carbon::parse('2026-12-15 14:00:00', 'Asia/Jakarta'));

        $this->gayo = Product::factory()->create(['name' => 'Arabika Gayo']);
    }

    public function test_dashboard_shows_sales_of_the_last_seven_days(): void
    {
        $this->sale('2026-12-15 09:00:00', 60, 9_000_000);
        $this->sale('2026-12-09 08:00:00', 12, 1_800_000);
        $this->sale('2026-12-08 23:59:00', 100, 15_000_000);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Penjualan 7 hari terakhir')
            ->assertSeeInOrder(["Rp\u{00A0}10.800.000", '72 kg dari 2 pesanan lunas'], false)
            ->assertSeeInOrder(['1,8 jt', '9 Des', '10 Des', '11 Des', '12 Des', '13 Des', '14 Des', '9 jt', 'Hari ini'])
            ->assertSee('15 Des 2026')
            ->assertSee('Rp&nbsp;9.000.000, 1 pesanan', false)
            ->assertSee('data-sales-table', false)
            ->assertSee(route('admin.sales.export'));
    }

    public function test_dashboard_shows_empty_sales_state(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada pesanan lunas dalam 7 hari terakhir.')
            ->assertDontSee('data-sales-table', false);
    }

    public function test_dashboard_groups_orders_by_the_action_they_wait_for(): void
    {
        $older = $this->sale('2026-12-14 10:00:00', 60, 9_000_000, attributes: ['code' => 'FK-LAMA', 'created_at' => now()->subDay()]);
        $newer = $this->sale('2026-12-15 10:00:00', 50, 7_500_000, OrderStatus::NeedsRefund, ['code' => 'FK-BARU']);
        $this->sale('2026-12-15 11:00:00', 40, 6_000_000, OrderStatus::Delivered, ['code' => 'FK-SELESAI']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSee('data-action-orders', false)
            ->assertSeeInOrder(['Perlu pengembalian dana', route('admin.orders.show', $newer), 'Siapkan untuk diambil', route('admin.orders.show', $older)])
            ->assertDontSee('FK-SELESAI');
    }

    public function test_orders_are_sorted_by_payment_time_and_long_waits_stand_out(): void
    {
        $this->sale('2026-12-15 09:30:00', 50, 7_500_000, attributes: ['customer_name' => 'Bayar Belakangan', 'created_at' => now()->subDays(6)]);
        $this->sale('2026-12-14 08:15:00', 50, 7_500_000, attributes: ['customer_name' => 'Bayar Kemarin', 'created_at' => now()->subDays(2)]);
        $this->sale('2026-12-11 10:00:00', 50, 7_500_000, attributes: ['customer_name' => 'Bayar Duluan', 'created_at' => now()->subDays(5)]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSeeInOrder(['Bayar Duluan', 'Lunas 4 hari lalu', 'Bayar Kemarin', 'Lunas kemarin', 'Bayar Belakangan', 'Lunas hari ini, 09.30']);

        $this->assertSame(1, substr_count($response->getContent(), 'is-late'));
    }

    public function test_long_task_shows_three_oldest_orders_and_links_to_the_rest(): void
    {
        foreach (range(1, 4) as $number) {
            $this->sale("2026-12-1{$number} 10:00:00", 50, 7_500_000, attributes: ['code' => "FK-NO{$number}", 'created_at' => now()->subDays(5 - $number)]);
        }

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSee('4 pesanan perlu dikerjakan')
            ->assertSeeInOrder(['FK-NO1', 'FK-NO2', 'FK-NO3', 'Lihat semua 4 pesanan'])
            ->assertDontSee('FK-NO4')
            ->assertSee(route('admin.orders.index', ['status' => 'paid', 'tipe' => 'pickup']));
    }

    public function test_admin_can_export_seven_day_sales_as_csv(): void
    {
        $this->sale('2026-12-15 09:00:00', 60, 9_000_000);
        $this->sale('2026-12-09 08:00:00', 12, 1_800_000);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.sales.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('penjualan-fakoe-kopi-2026-12-09-sampai-2026-12-15.csv');

        $csv = $response->streamedContent();
        $lines = explode("\n", trim($csv));

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertSame("\xEF\xBB\xBFTanggal;\"Pesanan lunas\";\"Terjual (kg)\";\"Omzet barang (Rp)\"", $lines[0]);
        $this->assertSame('"9 Desember 2026";1;12;1800000', $lines[1]);
        $this->assertSame('"15 Desember 2026";1;60;9000000', $lines[7]);
        $this->assertSame('Total;2;72;10800000', $lines[8]);
        $this->assertSame('"Arabika Gayo";72;10800000', $lines[11]);
    }

    public function test_owner_cannot_export_admin_sales(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.sales.export'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sale(string $paidAtWib, float $kg, int $subtotal, OrderStatus $status = OrderStatus::Paid, array $attributes = []): Order
    {
        $order = Order::factory()->create([
            'status' => $status,
            'subtotal' => $subtotal,
            'delivery_fee' => 0,
            'total' => $subtotal,
            ...$attributes,
        ]);

        OrderItem::factory()->for($order)->for($this->gayo)->create([
            'qty_kg' => $kg,
            'price_per_kg' => (int) round($subtotal / $kg),
            'subtotal' => $subtotal,
        ]);

        Payment::factory()->for($order)->create([
            'status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse($paidAtWib, 'Asia/Jakarta'),
        ]);

        return $order;
    }
}
