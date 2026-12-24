<?php

namespace Tests\Feature;

use App\Actions\HandleMidtransNotification;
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

    public function test_failed_lookup_from_home_shows_the_message_on_the_track_page(): void
    {
        $this->from(route('home'))
            ->followingRedirects()
            ->post(route('orders.track.store'), ['code' => 'fk-000000-xxxxx', 'contact' => '081234567890'])
            ->assertSee('Di mana kode pesanannya?')
            ->assertSee('Kode pesanan dan no. HP/email tidak cocok.')
            ->assertSee('value="FK-000000-XXXXX"', false)
            ->assertDontSee('081234567890');

        $this->from(route('home'))
            ->post(route('orders.track.store'), ['code' => '', 'contact' => ''])
            ->assertRedirect(route('orders.track'))
            ->assertSessionHasErrors(['code', 'contact']);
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
            ->assertSee('Nomor virtual account BCA')
            ->assertSee('1234 5678 901')
            ->assertSee('data-copy="12345678901"', false)
            ->assertSee('6.000.000')
            ->assertSee('60 kg');
    }

    public function test_virtual_account_page_shows_bank_specific_steps_and_change_bank_action(): void
    {
        $order = $this->pendingOrder();
        $this->pendingPayment($order, 'bri');
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '201', 'transaction_status' => 'pending'])]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSeeInOrder(['Selesaikan pembayaran', 'Bayar sebelum', 'Cara bayar', 'Buka BRImo, Internet Banking BRI, atau ATM BRI.', 'Pilih transfer ke BRI Virtual Account.'])
            ->assertSee('action="'.route('orders.change-bank', $order->code).'"', false)
            ->assertSee('Cek status pembayaran');
    }

    public function test_payment_page_shows_flash_message_once_inside_the_cream_band(): void
    {
        $order = $this->pendingOrder();
        $this->pendingPayment($order, 'bca');
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '201', 'transaction_status' => 'pending'])]);

        $html = $this->withSession(['orders.accessible' => [$order->code], 'status' => 'Pesanan berhasil dibuat.'])
            ->get(route('orders.show', $order->code))
            ->assertSeeInOrder(['class="pay-page"', 'Pesanan berhasil dibuat.', 'class="pay-card"'], false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Pesanan berhasil dibuat.'));
    }

    public function test_customer_can_change_bank_which_closes_the_old_virtual_account(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
        Http::fake(['api.sandbox.midtrans.com/v2/*/expire' => Http::response(['status_code' => '407', 'status_message' => 'Success, transaction is expired', 'transaction_status' => 'expire'])]);
        $order = $this->pendingOrder();
        $payment = $this->pendingPayment($order, 'bca');

        $this->withSession(['orders.accessible' => [$order->code]])
            ->post(route('orders.change-bank', $order->code))
            ->assertRedirect(route('orders.show', $order->code))
            ->assertSessionHas('status', 'VA BCA dibatalkan. Pilih bank lain untuk membuat nomor VA baru.');

        Http::assertSent(fn ($request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$payment->midtrans_order_id.'/expire');
        $this->assertSame(PaymentStatus::Cancelled, $payment->refresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertSee('Buat Virtual Account')
            ->assertSee('name="bank"', false);
    }

    public function test_expire_notification_for_the_replaced_virtual_account_keeps_the_order_payable(): void
    {
        $order = $this->pendingOrder();
        $payment = $this->pendingPayment($order, 'bca');
        $payment->update(['status' => PaymentStatus::Cancelled]);

        app(HandleMidtransNotification::class)->handle([
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => 'expire',
        ]);

        $this->assertSame(PaymentStatus::Cancelled, $payment->refresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
    }

    public function test_virtual_account_stays_when_midtrans_refuses_to_close_it(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
        Http::fake(['api.sandbox.midtrans.com/v2/*/expire' => Http::response(['status_code' => '412', 'status_message' => 'Transaction status cannot be updated.'])]);
        $order = $this->pendingOrder();
        $payment = $this->pendingPayment($order, 'bca');

        $this->withSession(['orders.accessible' => [$order->code]])
            ->post(route('orders.change-bank', $order->code))
            ->assertSessionHasErrors(['bank' => 'Bank belum bisa diganti. Coba lagi beberapa saat, atau bayar dengan nomor VA ini.']);

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_bank_cannot_be_changed_when_too_little_time_is_left(): void
    {
        Http::fake();
        $order = $this->pendingOrder(['expires_at' => now()->addMinutes(5)]);
        $payment = $this->pendingPayment($order, 'bca');

        $this->withSession(['orders.accessible' => [$order->code]])
            ->post(route('orders.change-bank', $order->code))
            ->assertSessionHasErrors('bank');

        Http::assertNothingSent();
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_unverified_visitor_cannot_change_bank(): void
    {
        Http::fake();
        $order = $this->pendingOrder();
        $payment = $this->pendingPayment($order, 'bca');

        $this->post(route('orders.change-bank', $order->code))
            ->assertRedirect(route('orders.track', ['kode' => $order->code]));

        Http::assertNothingSent();
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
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
            ->assertSee('Sedang dikemas')
            ->assertSeeInOrder([
                'Pesanan dibuat', '(selesai)',
                'Pembayaran diterima', '(selesai)',
                'Biji kopi sedang dikemas', '(sedang berjalan)',
                'Diambil di gudang', '(belum)',
            ]);
    }

    public function test_delivered_order_shows_every_step_done_with_lalamove_times(): void
    {
        $order = Order::factory()->delivery(77600)->create(['status' => OrderStatus::Delivered]);
        $delivery = Delivery::factory()->for($order)->create(['service_type' => 'VAN', 'lalamove_order_id' => 'LLM-1']);
        $delivery->trackingLogs()->createMany([
            ['status' => 'ASSIGNING_DRIVER', 'logged_at' => '2026-12-15 13:30:00', 'raw_payload' => []],
            ['status' => 'PICKED_UP', 'logged_at' => '2026-12-15 13:40:00', 'raw_payload' => []],
            ['status' => 'COMPLETED', 'logged_at' => '2026-12-15 14:25:00', 'raw_payload' => []],
        ]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('class="badge badge--gold"', false)
            ->assertSeeInOrder([
                'Biji kopi selesai dikemas', '15 Des, 13.30',
                'Dibawa kurir', '15 Des, 13.40', 'Lalamove Van',
                'Selesai', '15 Des, 14.25',
            ])
            ->assertDontSee('(sedang berjalan)');
    }

    public function test_expired_order_shows_message_instead_of_timeline(): void
    {
        $order = $this->pendingOrder(['status' => OrderStatus::Expired, 'expires_at' => now()->subHour()]);

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('class="badge badge--rust"', false)
            ->assertSee('Batas waktu pembayaran sudah habis')
            ->assertSee(route('catalog.index'))
            ->assertDontSee('class="timeline"', false);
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
            ->assertSee('Alamat antar')
            ->assertSee('Jl. Merdeka Utara No. 1, Jakarta')
            ->assertSee('Van (maks. 600 kg)')
            ->assertSee('Kurir Lalamove kami pesankan setelah biji kopi selesai dikemas.')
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
    private function pendingPayment(Order $order, string $bank): Payment
    {
        return Payment::factory()->for($order)->create([
            'bank' => $bank,
            'status' => PaymentStatus::Pending,
            'expires_at' => $order->expires_at,
        ]);
    }

    private function pendingOrder(array $attributes = []): Order
    {
        return Order::factory()->create([
            'status' => OrderStatus::PendingPayment,
            'expires_at' => now()->addHours(12),
            ...$attributes,
        ]);
    }
}
