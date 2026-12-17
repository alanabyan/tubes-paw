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
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MidtransNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_settlement_marks_order_paid_and_deducts_stock(): void
    {
        [$order, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);

        $this->notify($payment, 'settlement', 12000000, ['settlement_time' => '2026-12-14 19:47:33'])
            ->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame('2026-12-14 19:47:33', $payment->fresh()->paid_at->toDateTimeString());
        $this->assertEquals(380, $product->fresh()->stock_kg);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'qty_kg' => -120,
            'note' => "Pesanan {$order->code}",
        ]);
    }

    public function test_duplicate_settlement_deducts_stock_only_once(): void
    {
        [, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);

        $this->notify($payment, 'settlement', 12000000)->assertOk();
        $this->notify($payment, 'settlement', 12000000)->assertOk();

        $this->assertEquals(380, $product->fresh()->stock_kg);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_forged_notification_cannot_mark_order_paid(): void
    {
        [$order, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);
        $this->fakeStatus($payment, 'pending', 12000000);

        // Penyerang mengirim "settlement", tetapi status asli di Midtrans masih pending.
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => 'settlement',
            'gross_amount' => '12000000.00',
        ])->assertOk();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertEquals(500, $product->fresh()->stock_kg);
    }

    public function test_notification_is_retried_when_midtrans_status_api_fails(): void
    {
        [$order, $payment] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_message' => 'down'], 503)]);

        $this->postJson(route('midtrans.notification'), ['order_id' => $payment->midtrans_order_id])
            ->assertServiceUnavailable();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_unknown_order_id_is_acknowledged(): void
    {
        Http::fake();

        $this->postJson(route('midtrans.notification'), [
            'order_id' => 'payment_notif_test_M478787176_5850975f',
            'transaction_status' => 'settlement',
            'signature_key' => 'contoh',
        ])->assertOk();

        Http::assertNothingSent();
    }

    public function test_paid_order_with_insufficient_physical_stock_needs_refund(): void
    {
        [$order, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 100, qtyKg: 120, pricePerKg: 100000);

        $this->notify($payment, 'settlement', 12000000)->assertOk();

        $this->assertSame(OrderStatus::NeedsRefund, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertEquals(100, $product->fresh()->stock_kg);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_amount_mismatch_needs_refund_without_deducting_stock(): void
    {
        [$order, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);

        $this->notify($payment, 'settlement', 10000)->assertOk();

        $this->assertSame(OrderStatus::NeedsRefund, $order->fresh()->status);
        $this->assertEquals(500, $product->fresh()->stock_kg);
    }

    public function test_settlement_for_expired_order_with_enough_stock_is_paid(): void
    {
        [$order, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);
        $order->update(['status' => OrderStatus::Expired]);

        $this->notify($payment, 'settlement', 12000000)->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertEquals(380, $product->fresh()->stock_kg);
    }

    public function test_expire_marks_payment_and_order_expired(): void
    {
        [$order, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);

        $this->notify($payment, 'expire', 12000000, statusCode: '407')->assertOk();

        $this->assertSame(PaymentStatus::Expired, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertEquals(500, Product::query()->withReservedKg()->find($product->id)->availableStockKg());
    }

    public function test_cancelled_payment_keeps_order_waiting_for_new_virtual_account(): void
    {
        [$order, $payment] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);

        $this->notify($payment, 'cancel', 12000000)->assertOk();

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_pending_notification_changes_nothing(): void
    {
        [$order, $payment] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);

        $this->notify($payment, 'pending', 12000000, statusCode: '201')->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_order_page_syncs_status_from_midtrans_when_webhook_is_missing(): void
    {
        [$order, $payment, $product] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);
        Http::fake(["api.sandbox.midtrans.com/v2/{$payment->midtrans_order_id}/status" => Http::response([
            'status_code' => '200',
            'order_id' => $payment->midtrans_order_id,
            'gross_amount' => '12000000.00',
            'transaction_status' => 'settlement',
            'settlement_time' => '2026-12-14 19:47:33',
        ])]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('Pembayaran diterima<span class="visually-hidden"> (selesai)</span>', false);

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertEquals(380, $product->fresh()->stock_kg);
    }

    public function test_status_sync_is_throttled_per_order(): void
    {
        [$order, $payment] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([
            'status_code' => '201',
            'order_id' => $payment->midtrans_order_id,
            'gross_amount' => '12000000.00',
            'transaction_status' => 'pending',
        ])]);

        $this->withSession(['orders.accessible' => [$order->code]])->get(route('orders.show', $order->code))->assertOk();
        $this->withSession(['orders.accessible' => [$order->code]])->get(route('orders.show', $order->code))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_order_page_still_renders_when_midtrans_is_down(): void
    {
        [$order] = $this->pendingOrderWithPayment(stockKg: 500, qtyKg: 120, pricePerKg: 100000);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_message' => 'down'], 503)]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('Menunggu pembayaran');
    }

    /**
     * @return array{Order, Payment, Product}
     */
    private function pendingOrderWithPayment(int $stockKg, int $qtyKg, int $pricePerKg): array
    {
        $product = Product::factory()->create(['stock_kg' => $stockKg, 'min_order_kg' => 50]);
        $order = Order::factory()->create([
            'status' => OrderStatus::PendingPayment,
            'subtotal' => $qtyKg * $pricePerKg,
            'delivery_fee' => 0,
            'total' => $qtyKg * $pricePerKg,
            'expires_at' => now()->addHours(12),
        ]);
        OrderItem::factory()->for($order)->for($product)->create([
            'qty_kg' => $qtyKg,
            'price_per_kg' => $pricePerKg,
            'subtotal' => $qtyKg * $pricePerKg,
        ]);
        $payment = Payment::factory()->for($order)->create([
            'midtrans_order_id' => $order->code.'-1',
            'status' => PaymentStatus::Pending,
            'expires_at' => $order->expires_at,
        ]);

        return [$order, $payment, $product];
    }

    /**
     * Kirim notifikasi webhook; status aslinya dibalas oleh API status Midtrans palsu.
     *
     * @param  array<string, mixed>  $extra
     */
    private function notify(Payment $payment, string $transactionStatus, int $grossAmount, array $extra = [], string $statusCode = '200'): TestResponse
    {
        $this->fakeStatus($payment, $transactionStatus, $grossAmount, $extra, $statusCode);

        return $this->postJson(route('midtrans.notification'), [
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => $transactionStatus,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function fakeStatus(Payment $payment, string $transactionStatus, int $grossAmount, array $extra = [], string $statusCode = '200'): void
    {
        Http::fake(["api.sandbox.midtrans.com/v2/{$payment->midtrans_order_id}/status" => Http::response([
            'status_code' => $statusCode,
            'order_id' => $payment->midtrans_order_id,
            'gross_amount' => number_format($grossAmount, 2, '.', ''),
            'transaction_status' => $transactionStatus,
            'payment_type' => 'bank_transfer',
            ...$extra,
        ])]);
    }
}
