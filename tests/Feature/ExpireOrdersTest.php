<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExpireOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_unpaid_order_is_expired(): void
    {
        $order = $this->order(expiresAt: now()->subMinute());
        $payment = $this->payment($order);
        $this->fakeMidtransStatus('expire');

        $this->artisan('orders:expire')
            ->expectsOutput('1 pesanan ditandai kedaluwarsa.')
            ->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Expired, $payment->fresh()->status);
    }

    public function test_order_without_virtual_account_is_expired_without_calling_midtrans(): void
    {
        $order = $this->order(expiresAt: now()->subMinute());
        Http::fake();

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_order_still_within_payment_window_is_untouched(): void
    {
        $order = $this->order(expiresAt: now()->addHour());
        Http::fake();

        $this->artisan('orders:expire')->expectsOutput('0 pesanan ditandai kedaluwarsa.');

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_order_paid_at_last_minute_is_marked_paid_instead_of_expired(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500]);
        $order = $this->order(expiresAt: now()->subMinute(), total: 5000000);
        OrderItem::factory()->for($order)->for($product)->create(['qty_kg' => 50, 'price_per_kg' => 100000, 'subtotal' => 5000000]);
        $this->payment($order);
        $this->fakeMidtransStatus('settlement', '5000000.00');

        $this->artisan('orders:expire')->expectsOutput('0 pesanan ditandai kedaluwarsa.');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertEquals(450, $product->fresh()->stock_kg);
    }

    public function test_order_is_still_expired_when_midtrans_is_unreachable(): void
    {
        $order = $this->order(expiresAt: now()->subMinute());
        $this->payment($order);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_message' => 'down'], 503)]);

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
    }

    public function test_other_statuses_are_untouched(): void
    {
        $paid = $this->order(expiresAt: now()->subHour(), status: OrderStatus::Paid);
        Http::fake();

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Paid, $paid->fresh()->status);
    }

    public function test_command_is_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains((string) $event->command, 'orders:expire'));

        $this->assertCount(1, $events);
    }

    public function test_cron_endpoint_requires_secret(): void
    {
        config(['services.cron.secret' => 'rahasia-cron']);

        $this->get(route('cron.expire-orders'))->assertForbidden();
        $this->withHeader('Authorization', 'Bearer salah')->get(route('cron.expire-orders'))->assertForbidden();
    }

    public function test_cron_endpoint_is_closed_when_secret_is_not_set(): void
    {
        config(['services.cron.secret' => null]);

        $this->withHeader('Authorization', 'Bearer ')->get(route('cron.expire-orders'))->assertForbidden();
    }

    public function test_cron_endpoint_expires_overdue_orders(): void
    {
        config(['services.cron.secret' => 'rahasia-cron']);
        $order = $this->order(expiresAt: now()->subMinute());
        Http::fake();

        $this->withHeader('Authorization', 'Bearer rahasia-cron')
            ->get(route('cron.expire-orders'))
            ->assertOk()
            ->assertJson(['expired' => 1]);

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
    }

    private function order($expiresAt, int $total = 5000000, OrderStatus $status = OrderStatus::PendingPayment): Order
    {
        return Order::factory()->create([
            'status' => $status,
            'subtotal' => $total,
            'delivery_fee' => 0,
            'total' => $total,
            'expires_at' => $expiresAt,
        ]);
    }

    private function payment(Order $order): Payment
    {
        return Payment::factory()->for($order)->create([
            'midtrans_order_id' => $order->code.'-1',
            'status' => PaymentStatus::Pending,
            'expires_at' => $order->expires_at,
        ]);
    }

    private function fakeMidtransStatus(string $transactionStatus, string $grossAmount = '5000000.00'): void
    {
        Http::fake(['api.sandbox.midtrans.com/*' => fn ($request) => Http::response([
            'status_code' => '200',
            'order_id' => str($request->url())->between('/v2/', '/status')->value(),
            'gross_amount' => $grossAmount,
            'transaction_status' => $transactionStatus,
        ])]);
    }
}
