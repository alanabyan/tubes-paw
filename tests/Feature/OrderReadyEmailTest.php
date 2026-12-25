<?php

namespace Tests\Feature;

use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Mail\OrderReadyForPickupMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class OrderReadyEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_is_emailed_once_when_order_is_ready(): void
    {
        Mail::fake();
        $order = $this->paidPickupOrder();
        $this->actingAs(User::factory()->create());

        $this->patch(route('admin.orders.ready', $order))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Pesanan FK-261224-ABCDE ditandai siap diambil. Email pemberitahuan dikirim ke budi@example.com.');
        $this->patch(route('admin.orders.ready', $order))->assertSessionHasErrors('order');

        Mail::assertSentCount(1);
        Mail::assertSent(OrderReadyForPickupMail::class, fn (OrderReadyForPickupMail $mail): bool => $mail->hasTo('budi@example.com')
            && $mail->order->is($order));
    }

    public function test_email_tells_what_to_pick_up_and_where(): void
    {
        config(['services.warehouse.address' => 'Jl. Gudang No. 1, Jakarta']);
        $order = $this->paidPickupOrder(['customer_name' => 'Budi <b>Santoso</b>']);
        OrderItem::factory()->for($order)->for(Product::factory()->create(['name' => 'Arabika Gayo']))->create(['qty_kg' => 1250]);

        $mail = new OrderReadyForPickupMail($order);

        $mail->assertHasSubject('Pesanan FK-261224-ABCDE siap diambil');

        foreach (['FK-261224-ABCDE', 'Jl. Gudang No. 1, Jakarta', 'Arabika Gayo', '1.250 kg', route('orders.track', ['kode' => $order->code])] as $text) {
            $mail->assertSeeInHtml($text);
            $mail->assertSeeInText($text);
        }

        $mail->assertDontSeeInHtml('<b>Santoso</b>', false);
    }

    public function test_order_stays_ready_and_admin_is_warned_when_email_fails(): void
    {
        Mail::shouldReceive('to->send')->once()->andThrow(new RuntimeException('Server email mati'));
        $order = $this->paidPickupOrder();

        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->patch(route('admin.orders.ready', $order))
            ->assertOk()
            ->assertSee('Pesanan FK-261224-ABCDE ditandai siap diambil.')
            ->assertSee('Email ke budi@example.com belum terkirim. Coba kirim ulang, atau kabari pelanggan lewat nomor 081234567890.');

        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->status);
    }

    public function test_admin_is_warned_when_mail_is_only_written_to_the_log(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);

        $this->actingAs(User::factory()->create())
            ->patch(route('admin.orders.ready', $this->paidPickupOrder()))
            ->assertSessionHasErrors('order');
    }

    public function test_admin_can_resend_the_email_while_order_waits_for_pickup(): void
    {
        Mail::fake();
        $order = $this->paidPickupOrder(['status' => OrderStatus::ReadyForPickup]);
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.orders.show', $order))->assertSee(route('admin.orders.ready-email', $order));

        $this->post(route('admin.orders.ready-email', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status', 'Email siap diambil dikirim ulang ke budi@example.com.');

        Mail::assertSent(OrderReadyForPickupMail::class, fn (OrderReadyForPickupMail $mail): bool => $mail->hasTo('budi@example.com'));
        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->status);
    }

    public function test_email_cannot_be_resent_before_ready_or_after_pickup(): void
    {
        Mail::fake();
        $order = $this->paidPickupOrder();
        $this->actingAs(User::factory()->create());

        foreach ([OrderStatus::Paid, OrderStatus::PickedUp] as $status) {
            $order->update(['status' => $status]);

            $this->get(route('admin.orders.show', $order))->assertDontSee(route('admin.orders.ready-email', $order));
            $this->post(route('admin.orders.ready-email', $order))->assertSessionHasErrors('order');
        }

        Mail::assertNothingSent();
    }

    public function test_owner_cannot_resend_the_email(): void
    {
        Mail::fake();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.orders.ready-email', $this->paidPickupOrder(['status' => OrderStatus::ReadyForPickup])))
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function paidPickupOrder(array $attributes = []): Order
    {
        return Order::factory()->paid()->create([
            'code' => 'FK-261224-ABCDE',
            'customer_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'delivery_type' => DeliveryType::Pickup,
            ...$attributes,
        ]);
    }
}
