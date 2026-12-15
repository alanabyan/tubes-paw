<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_page_requires_verification(): void
    {
        $order = $this->pendingOrder();

        $this->get(route('orders.show', $order->code))
            ->assertRedirect(route('orders.track', ['kode' => $order->code]));
    }

    public function test_track_page_prefills_code(): void
    {
        $this->get(route('orders.track', ['kode' => 'fk-261214-abcde']))
            ->assertOk()
            ->assertSee('value="FK-261214-ABCDE"', false);
    }

    public function test_customer_can_verify_with_phone(): void
    {
        $order = $this->pendingOrder(['phone' => '081234567890']);

        $this->post(route('orders.track.store'), ['code' => strtolower($order->code), 'contact' => '+62 812-3456-7890'])
            ->assertRedirect(route('orders.show', $order->code))
            ->assertSessionHas('orders.accessible', [$order->code]);
    }

    public function test_customer_can_verify_with_email(): void
    {
        $order = $this->pendingOrder(['email' => 'budi@example.com']);

        $this->post(route('orders.track.store'), ['code' => $order->code, 'contact' => 'Budi@Example.com'])
            ->assertRedirect(route('orders.show', $order->code));
    }

    public function test_wrong_contact_gets_same_message_as_wrong_code(): void
    {
        $order = $this->pendingOrder(['phone' => '081234567890', 'email' => 'budi@example.com']);
        $message = 'Kode pesanan dan no. HP/email tidak cocok.';

        $this->post(route('orders.track.store'), ['code' => $order->code, 'contact' => '089999999999'])
            ->assertSessionHasErrors(['code' => $message])
            ->assertSessionMissing('orders.accessible');

        $this->post(route('orders.track.store'), ['code' => 'FK-000000-XXXXX', 'contact' => '081234567890'])
            ->assertSessionHasErrors(['code' => $message]);
    }

    public function test_order_lookup_is_rate_limited(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post(route('orders.track.store'), ['code' => 'FK-X', 'contact' => '081'])->assertRedirect();
        }

        $this->post(route('orders.track.store'), ['code' => 'FK-X', 'contact' => '081'])->assertTooManyRequests();
    }

    public function test_verified_customer_sees_virtual_account_and_items(): void
    {
        $order = $this->pendingOrder(['total' => 6000000]);
        OrderItem::factory()->for($order)->create(['qty_kg' => 60, 'price_per_kg' => 100000, 'subtotal' => 6000000]);
        Payment::factory()->for($order)->create([
            'bank' => 'bca',
            'va_number' => '12345678901',
            'status' => PaymentStatus::Pending,
            'expires_at' => $order->expires_at,
        ]);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '201', 'transaction_status' => 'pending'])]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Virtual Account BCA')
            ->assertSee('12345678901')
            ->assertSee('6.000.000')
            ->assertSee('60 kg');
    }

    public function test_order_without_virtual_account_shows_bank_picker(): void
    {
        $order = $this->pendingOrder();

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('Buat Virtual Account')
            ->assertSee('name="bank"', false);
    }

    public function test_customer_can_create_virtual_account_from_order_page(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
        Http::fake(['api.sandbox.midtrans.com/v2/charge' => Http::response(['status_code' => '201', 'va_numbers' => [['va_number' => '555']]])]);
        $order = $this->pendingOrder();

        $this->withSession(['orders.accessible' => [$order->code]])
            ->post(route('orders.pay', $order->code), ['bank' => 'bri'])
            ->assertRedirect(route('orders.show', $order->code));

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'bank' => 'bri', 'va_number' => '555']);
    }

    public function test_unverified_visitor_cannot_create_virtual_account(): void
    {
        Http::fake();
        $order = $this->pendingOrder();

        $this->post(route('orders.pay', $order->code), ['bank' => 'bri'])
            ->assertRedirect(route('orders.track', ['kode' => $order->code]));

        Http::assertNothingSent();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_order_past_payment_window_shows_expired_message(): void
    {
        $order = $this->pendingOrder(['expires_at' => now()->subMinute()]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertSee('Batas waktu pembayaran sudah habis')
            ->assertDontSee('Buat Virtual Account');
    }

    public function test_paid_pickup_order_shows_confirmation(): void
    {
        $order = $this->pendingOrder(['status' => OrderStatus::Paid]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertSee('Pembayaran diterima.');
    }

    public function test_delivery_order_shows_delivery_details(): void
    {
        $order = Order::factory()->paid()->delivery(77600)->create();
        Delivery::factory()->for($order)->create([
            'dropoff_address' => 'Jl. Merdeka Utara No. 1, Jakarta',
            'service_type' => 'VAN',
        ]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('Pengiriman')
            ->assertSee('Jl. Merdeka Utara No. 1, Jakarta')
            ->assertSee('Van (maks. 600 kg)')
            ->assertSee('Belum dipesan')
            ->assertSee('77.600');
    }

    public function test_pickup_order_has_no_delivery_details(): void
    {
        $order = Order::factory()->paid()->create();

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertDontSee('data-delivery-info', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pendingOrder(array $attributes = []): Order
    {
        return Order::factory()->create([
            'status' => OrderStatus::PendingPayment,
            'expires_at' => now()->addHours(12),
            ...$attributes,
        ]);
    }
}
