<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Kriteria selesai produk (PRD bagian 12) dalam satu alur: pelanggan tanpa akun
 * memesan 50 kg ambil di tempat, membayar VA sandbox, webhook masuk dua kali,
 * admin menyerahkan barang, dan owner melihat penjualannya.
 */
class CustomerJourneyTest extends TestCase
{
    use RefreshDatabase;

    private string $midtransStatus = 'pending';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/v2/charge')) {
                return Http::response([
                    'status_code' => '201',
                    'transaction_status' => 'pending',
                    'va_numbers' => [['bank' => 'bca', 'va_number' => '12345678901']],
                ]);
            }

            if (preg_match('#/v2/([^/]+)/status$#', $request->url(), $matches)) {
                return Http::response([
                    'status_code' => $this->midtransStatus === 'settlement' ? '200' : '201',
                    'order_id' => $matches[1],
                    'gross_amount' => '5000000.00',
                    'transaction_status' => $this->midtransStatus,
                    'payment_type' => 'bank_transfer',
                    'settlement_time' => '2026-12-15 10:20:00',
                ]);
            }

            return Http::response(['message' => 'unexpected'], 500);
        });
    }

    public function test_guest_buys_50_kg_pays_virtual_account_and_picks_up(): void
    {
        $product = Product::factory()->create(['name' => 'Arabika Gayo', 'price_per_kg' => 100_000, 'stock_kg' => 500, 'min_order_kg' => 50, 'min_stock_kg' => 0]);

        // Di bawah 50 kg atau melebihi stok ditolak dengan pesan jelas.
        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 40])
            ->assertSessionHasErrors(['qty_kg' => 'Minimal order Arabika Gayo adalah 50 kg.']);
        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 600])
            ->assertSessionHasErrors('qty_kg');

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 50])->assertSessionHasNoErrors();
        $this->get(route('checkout.create'))->assertOk()->assertSee('5.000.000');

        $this->post(route('checkout.store'), [
            'customer_name' => 'Budi Santoso',
            'phone' => '0812 3456 7890',
            'email' => 'budi@example.com',
            'delivery_type' => 'pickup',
            'bank' => 'bca',
            'expected_total' => 5_000_000,
        ])->assertSessionHasNoErrors();

        $order = Order::sole();

        $this->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('Menunggu pembayaran')
            ->assertSee('12345678901');

        // Midtrans mengirim notifikasi lunas dua kali: stok hanya dipotong sekali.
        $this->midtransStatus = 'settlement';
        $payment = $order->payments()->sole();
        $this->postJson(route('midtrans.notification'), ['order_id' => $payment->midtrans_order_id])->assertOk();
        $this->postJson(route('midtrans.notification'), ['order_id' => $payment->midtrans_order_id])->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertEquals(450, $product->fresh()->stock_kg);
        $this->assertDatabaseCount('stock_movements', 1);

        $this->get(route('orders.show', $order->code))->assertSee('Pembayaran diterima');

        // Admin menyiapkan lalu menyerahkan barang setelah mencocokkan kode dan nama.
        $admin = User::factory()->create();
        $this->actingAs($admin)->patch(route('admin.orders.ready', $order))->assertSessionHasNoErrors();
        $this->patch(route('admin.orders.picked-up', $order), ['code' => $order->code, 'contact' => 'Budi Santoso'])->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::PickedUp, $order->fresh()->status);

        // Owner melihat penjualan lunas itu di grafik.
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertSeeInOrder(['Omzet barang', '5.000.000', 'Biji kopi terjual', '50 kg', 'Pesanan lunas', '1']);
    }
}
