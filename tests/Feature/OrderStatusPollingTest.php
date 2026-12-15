<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderStatusPollingTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->order = Order::factory()->create([
            'code' => 'FK-261215-TUNGG',
            'status' => OrderStatus::PendingPayment,
            'expires_at' => now()->addHours(12),
            'subtotal' => 5_000_000,
            'total' => 5_000_000,
        ]);
        OrderItem::factory()->for($this->order)->for(Product::factory()->create(['stock_kg' => 500]))->create(['qty_kg' => 50, 'subtotal' => 5_000_000]);
        $this->payment = Payment::factory()->for($this->order)->create([
            'midtrans_order_id' => 'FK-261215-TUNGG-1',
            'status' => PaymentStatus::Pending,
            'expires_at' => $this->order->expires_at,
        ]);
    }

    public function test_order_page_watches_payment_while_virtual_account_is_open(): void
    {
        $this->fakeMidtrans('pending');

        $this->withSession(['orders.accessible' => [$this->order->code]])
            ->get(route('orders.show', $this->order->code))
            ->assertOk()
            ->assertSee('data-payment-watch', false)
            ->assertSee('data-status-url="'.route('orders.status', $this->order->code).'"', false)
            ->assertSee('data-current-status="pending_payment"', false)
            ->assertSee('Halaman ini diperbarui otomatis begitu pembayaran diterima.');
    }

    public function test_paid_order_page_stops_watching(): void
    {
        $this->order->update(['status' => OrderStatus::Paid]);

        $this->withSession(['orders.accessible' => [$this->order->code]])
            ->get(route('orders.show', $this->order->code))
            ->assertOk()
            ->assertDontSee('data-payment-watch', false);
    }

    public function test_status_endpoint_reports_status_written_by_webhook(): void
    {
        $this->fakeMidtrans('pending');

        $this->withSession(['orders.accessible' => [$this->order->code]])
            ->getJson(route('orders.status', $this->order->code))
            ->assertOk()
            ->assertExactJson(['status' => 'pending_payment']);

        $this->order->update(['status' => OrderStatus::Paid]);

        $this->getJson(route('orders.status', $this->order->code))->assertExactJson(['status' => 'paid']);
    }

    public function test_status_endpoint_asks_midtrans_when_webhook_has_not_arrived(): void
    {
        $this->fakeMidtrans('settlement');

        $this->withSession(['orders.accessible' => [$this->order->code]])
            ->getJson(route('orders.status', $this->order->code))
            ->assertOk()
            ->assertExactJson(['status' => 'paid']);

        $this->assertSame(PaymentStatus::Paid, $this->payment->fresh()->status);
    }

    public function test_status_endpoint_requires_order_verification(): void
    {
        Http::fake();

        $this->getJson(route('orders.status', $this->order->code))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_status_endpoint_is_rate_limited(): void
    {
        $this->fakeMidtrans('pending');
        $this->withSession(['orders.accessible' => [$this->order->code]]);

        foreach (range(1, 60) as $attempt) {
            $this->getJson(route('orders.status', $this->order->code))->assertOk();
        }

        $this->getJson(route('orders.status', $this->order->code))->assertTooManyRequests();
    }

    private function fakeMidtrans(string $transactionStatus): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/FK-261215-TUNGG-1/status' => Http::response([
            'status_code' => $transactionStatus === 'settlement' ? '200' : '201',
            'order_id' => 'FK-261215-TUNGG-1',
            'gross_amount' => '5000000.00',
            'transaction_status' => $transactionStatus,
            'payment_type' => 'bank_transfer',
            'settlement_time' => now()->toDateTimeString(),
        ])]);
    }
}
