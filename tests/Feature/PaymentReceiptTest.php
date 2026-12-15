<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_downloads_receipt_pdf_for_paid_order(): void
    {
        $order = $this->paidOrder();

        $response = $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.receipt', $order->code));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('Bukti-Bayar-FK-261215-LUNAS.pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_receipt_contains_order_payment_and_items(): void
    {
        $order = $this->paidOrder()->load(['items.product', 'paidPayment', 'delivery']);

        $html = view('receipts.payment', ['order' => $order, 'payment' => $order->paidPayment])->render();

        foreach ([
            'BUKTI PEMBAYARAN', 'LUNAS', 'FK-261215-LUNAS', 'FK-261215-LUNAS-1',
            '15 Desember 2026, 10:20 WIB', 'Virtual Account BCA', '12345678901',
            'Budi Santoso', '081234567890', 'Arabika Gayo', '60 kg', 'Rp 100.000', 'Rp 6.000.000',
            'Rp 77.600', 'Rp 6.077.600', 'Jl. Merdeka Utara No. 1, Jakarta',
        ] as $text) {
            $this->assertStringContainsString($text, str_replace("\u{a0}", ' ', $html), "Bukti bayar tidak memuat: {$text}");
        }
    }

    public function test_order_page_shows_download_button_only_when_paid(): void
    {
        $paid = $this->paidOrder();
        $pending = Order::factory()->create(['status' => OrderStatus::PendingPayment, 'expires_at' => now()->addHours(5)]);

        $this->withSession(['orders.accessible' => [$paid->code, $pending->code]])
            ->get(route('orders.show', $paid->code))
            ->assertSee('Download bukti bayar (PDF)')
            ->assertSee(route('orders.receipt', $paid->code));

        $this->get(route('orders.show', $pending->code))->assertDontSee('data-receipt-download', false);
    }

    public function test_receipt_is_not_available_before_payment_or_when_refund_is_needed(): void
    {
        $pending = Order::factory()->create(['status' => OrderStatus::PendingPayment]);
        $refund = $this->paidOrder(['code' => 'FK-261215-REFND', 'status' => OrderStatus::NeedsRefund]);

        $this->withSession(['orders.accessible' => [$pending->code, $refund->code]])
            ->get(route('orders.receipt', $pending->code))
            ->assertNotFound();

        $this->get(route('orders.receipt', $refund->code))->assertNotFound();
    }

    public function test_receipt_requires_order_verification(): void
    {
        $order = $this->paidOrder();

        $this->get(route('orders.receipt', $order->code))
            ->assertRedirect(route('orders.track', ['kode' => $order->code]));
    }

    public function test_admin_can_download_receipt_and_owner_cannot(): void
    {
        $order = $this->paidOrder();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.show', $order))
            ->assertSee(route('admin.orders.receipt', $order));

        $this->get(route('admin.orders.receipt', $order))
            ->assertOk()
            ->assertDownload('Bukti-Bayar-FK-261215-LUNAS.pdf');

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.orders.receipt', $order))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function paidOrder(array $attributes = []): Order
    {
        $order = Order::factory()->paid()->delivery(77_600)->create([
            'code' => 'FK-261215-LUNAS',
            'customer_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'subtotal' => 6_000_000,
            'total' => 6_077_600,
            ...$attributes,
        ]);
        OrderItem::factory()->for($order)->for(Product::factory()->create(['name' => 'Arabika Gayo']))->create([
            'qty_kg' => 60,
            'price_per_kg' => 100_000,
            'subtotal' => 6_000_000,
        ]);
        Delivery::factory()->for($order)->create(['dropoff_address' => 'Jl. Merdeka Utara No. 1, Jakarta']);
        Payment::factory()->for($order)->create([
            'midtrans_order_id' => $order->code.'-1',
            'bank' => 'bca',
            'va_number' => '12345678901',
            'status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-12-15 10:20:00'),
        ]);

        return $order;
    }
}
