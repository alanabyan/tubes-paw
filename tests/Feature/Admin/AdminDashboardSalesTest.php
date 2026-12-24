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
            ->assertSeeInOrder(['Omzet', "Rp\u{00A0}10.800.000", 'Terjual', '72 kg', 'Pesanan lunas', '2'], false)
            ->assertSeeInOrder(['9 Des', '10 Des', '11 Des', '12 Des', '13 Des', '14 Des', '15 Des'])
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

    public function test_dashboard_lists_orders_needing_action_oldest_first(): void
    {
        $older = $this->sale('2026-12-14 10:00:00', 60, 9_000_000, attributes: ['code' => 'FK-LAMA', 'created_at' => now()->subDay()]);
        $newer = $this->sale('2026-12-15 10:00:00', 50, 7_500_000, OrderStatus::NeedsRefund, ['code' => 'FK-BARU']);
        $this->sale('2026-12-15 11:00:00', 40, 6_000_000, OrderStatus::Delivered, ['code' => 'FK-SELESAI']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSee('data-action-orders', false)
            ->assertSeeInOrder([$older->code, 'Lunas', $newer->code, 'Perlu pengembalian dana'])
            ->assertSee(route('admin.orders.show', $older))
            ->assertDontSee('FK-SELESAI');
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
