<?php

namespace Tests\Feature;

use App\Actions\HandleMidtransNotification;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Mail\OrderPaidMail;
use App\Mail\OrderPlacedMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class OrderEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_gets_the_order_code_by_email_after_checkout(): void
    {
        Mail::fake();

        $this->checkout()->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'Kode pesanan juga kami kirim ke budi@example.com.'));

        $order = Order::sole();
        Mail::assertSentCount(1);
        Mail::assertSent(OrderPlacedMail::class, fn (OrderPlacedMail $mail): bool => $mail->hasTo('budi@example.com') && $mail->order->is($order));
    }

    public function test_checkout_still_succeeds_when_email_fails(): void
    {
        Mail::shouldReceive('to->send')->once()->andThrow(new RuntimeException('550 <budi@example.com> ditolak'));
        Log::shouldReceive('error')->once()->withArgs(
            fn (string $message, array $context): bool => $message === 'Email pesanan gagal dikirim' && ! str_contains($context['error'], 'budi@example.com'),
        );
        Log::shouldReceive('warning', 'info', 'debug')->zeroOrMoreTimes();

        $this->checkout()->assertSessionHas('status', fn (string $status): bool => ! str_contains($status, 'budi@example.com'));

        $this->assertSame(OrderStatus::PendingPayment, Order::sole()->status);
    }

    public function test_placed_email_shows_code_total_and_deadline_without_the_typed_name(): void
    {
        $order = $this->order(['customer_name' => 'Klik situs-palsu.test', 'expires_at' => '2026-12-26 21:30:00', 'total' => 8_250_000]);
        $mail = new OrderPlacedMail($order);

        $mail->assertHasSubject("Pesanan {$order->code} menunggu pembayaran");

        foreach ([$order->code, 'Sabtu, 26 Desember 2026, 21.30 WIB', 'Arabika Gayo', '8.250.000', route('orders.track', ['kode' => $order->code])] as $text) {
            $mail->assertSeeInHtml($text);
            $mail->assertSeeInText($text);
        }

        $mail->assertDontSeeInHtml('situs-palsu.test');
        $mail->assertDontSeeInText('situs-palsu.test');
    }

    public function test_customer_is_emailed_once_when_payment_settles(): void
    {
        Mail::fake();
        $payment = Payment::factory()->for($this->order())->create();

        $this->settle($payment);
        $this->settle($payment);

        Mail::assertSentCount(1);
        Mail::assertSent(OrderPaidMail::class, fn (OrderPaidMail $mail): bool => $mail->hasTo('budi@example.com'));
    }

    public function test_no_paid_email_when_the_order_needs_a_refund(): void
    {
        Mail::fake();
        $order = $this->order();
        $order->items->first()->product->forceFill(['stock_kg' => 10])->save();

        $this->settle(Payment::factory()->for($order)->create());

        $this->assertSame(OrderStatus::NeedsRefund, $order->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_payment_is_kept_when_the_paid_email_fails(): void
    {
        Mail::shouldReceive('to->send')->once()->andThrow(new RuntimeException('Server email mati'));
        $order = $this->order();

        $this->settle(Payment::factory()->for($order)->create());

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_paid_email_explains_the_next_step_for_each_delivery_type(): void
    {
        $pickup = new OrderPaidMail($this->order(['delivery_type' => DeliveryType::Pickup]));
        $pickup->assertSeeInHtml('siap diambil di gudang');
        $pickup->assertSeeInText('siap diambil di gudang');

        $delivery = new OrderPaidMail($this->order(['delivery_type' => DeliveryType::Delivery]));
        $delivery->assertSeeInHtml('Kurir Lalamove kami pesankan');
        $delivery->assertSeeInText('Kurir Lalamove kami pesankan');
    }

    private function settle(Payment $payment): void
    {
        app(HandleMidtransNotification::class)->handle([
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => 'settlement',
            'gross_amount' => (string) $payment->order->total,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function order(array $attributes = []): Order
    {
        $order = Order::factory()->create(['email' => 'budi@example.com', 'delivery_type' => DeliveryType::Pickup, ...$attributes]);
        $product = Product::factory()->create(['name' => 'Arabika Gayo', 'stock_kg' => 500]);
        OrderItem::factory()->for($order)->for($product)->create(['qty_kg' => 50]);

        return $order;
    }

    private function checkout(): TestResponse
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-test', 'services.midtrans.is_production' => false]);
        Http::preventStrayRequests();
        Http::fake(['api.sandbox.midtrans.com/v2/charge' => Http::response([
            'status_code' => '201',
            'transaction_status' => 'pending',
            'va_numbers' => [['bank' => 'bca', 'va_number' => '12345678901']],
        ])]);

        $product = Product::factory()->create(['price_per_kg' => 100_000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        return $this->withSession(['cart' => [$product->id => 50]])->post(route('checkout.store'), [
            'customer_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'delivery_type' => 'pickup',
            'bank' => 'bca',
            'expected_total' => 5_000_000,
        ])->assertSessionHasNoErrors()->assertRedirect();
    }
}
