<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'SB-Mid-server-test', 'services.midtrans.is_production' => false]);
        Http::preventStrayRequests();
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_status' => 'pending',
                'va_numbers' => [['bank' => 'bca', 'va_number' => '12345678901']],
            ]),
        ]);
    }

    public function test_checkout_page_shows_cart_summary_and_form(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 60]])
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('6.000.000')
            ->assertSee('name="customer_name"', false)
            ->assertSee('name="expected_total" value="6000000"', false);
    }

    public function test_empty_cart_redirects_to_cart(): void
    {
        $this->get(route('checkout.create'))->assertRedirect(route('cart.index'));
    }

    public function test_cart_with_stock_problem_redirects_to_cart(): void
    {
        $product = Product::factory()->create(['stock_kg' => 100, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 150]])
            ->get(route('checkout.create'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_guest_can_place_pickup_order(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');

        $arabika = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);
        $robusta = Product::factory()->create(['price_per_kg' => 50000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $response = $this->withSession(['cart' => [$arabika->id => 60, $robusta->id => 100]])
            ->post(route('checkout.store'), $this->validPayload(['expected_total' => 11000000]));

        $order = Order::sole();

        $response->assertRedirect(route('orders.show', $order->code))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('cart')
            ->assertSessionHas('orders.accessible', [$order->code]);

        $this->assertMatchesRegularExpression('/^FK-261214-[A-Z2-9]{5}$/', $order->code);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(DeliveryType::Pickup, $order->delivery_type);
        $this->assertSame('Budi Santoso', $order->customer_name);
        $this->assertSame('081234567890', $order->phone);
        $this->assertSame('budi@example.com', $order->email);
        $this->assertSame(11000000, $order->subtotal);
        $this->assertSame(0, $order->delivery_fee);
        $this->assertSame(11000000, $order->total);
        $this->assertTrue($order->expires_at->equalTo(now()->addHours(12)));

        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $arabika->id, 'qty_kg' => 60, 'price_per_kg' => 100000, 'subtotal' => 6000000]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $robusta->id, 'qty_kg' => 100, 'price_per_kg' => 50000, 'subtotal' => 5000000]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'midtrans_order_id' => $order->code.'-1', 'bank' => 'bca', 'va_number' => '12345678901', 'status' => 'pending']);
    }

    public function test_order_is_kept_when_virtual_account_fails(): void
    {
        config(['services.midtrans.server_key' => null]);
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $response = $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['expected_total' => 5000000]));

        $order = Order::sole();

        $response->assertRedirect(route('orders.show', $order->code))
            ->assertSessionHasErrors('bank')
            ->assertSessionMissing('cart');
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'failed', 'va_number' => null]);
    }

    public function test_bank_must_be_chosen(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['bank' => 'mandiri']))
            ->assertSessionHasErrors('bank');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_reserves_stock_without_changing_physical_stock(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 200]])
            ->post(route('checkout.store'), $this->validPayload(['expected_total' => 20000000]));

        $product = Product::query()->withReservedKg()->findOrFail($product->id);

        $this->assertEquals(500, $product->stock_kg);
        $this->assertEquals(300, $product->availableStockKg());
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_copied_price_is_not_affected_by_later_price_change(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['expected_total' => 5000000]));

        $product->update(['price_per_kg' => 120000]);

        $this->assertSame(100000, OrderItem::sole()->price_per_kg);
    }

    public function test_checkout_is_rejected_when_stock_was_reserved_by_someone_else(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 200, 'min_order_kg' => 50]);
        OrderItem::factory()
            ->for(Order::factory()->state(['status' => OrderStatus::PendingPayment, 'expires_at' => now()->addHours(5)]))
            ->for($product)
            ->create(['qty_kg' => 120]);

        $this->withSession(['cart' => [$product->id => 100]])
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), $this->validPayload(['expected_total' => 10000000]))
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors(['cart' => "Stok {$product->name} yang tersedia tinggal 80 kg."])
            ->assertSessionHas('cart', [$product->id => 100]);

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_second_checkout_for_same_stock_is_rejected(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 150, 'min_order_kg' => 50]);
        $customer = ['customer_name' => 'Budi', 'phone' => '081234567890', 'email' => 'budi@example.com'];
        $placeOrder = app(PlaceOrder::class);

        $placeOrder->handle($customer, DeliveryType::Pickup, [$product->id => 100]);

        try {
            $placeOrder->handle($customer, DeliveryType::Pickup, [$product->id => 100]);
            $this->fail('Checkout kedua seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cart', $exception->errors());
        }

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_checkout_is_rejected_when_price_changed_after_page_was_opened(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 120000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['expected_total' => 5000000]))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_with_empty_cart_is_rejected(): void
    {
        $this->post(route('checkout.store'), $this->validPayload(['expected_total' => 0]))
            ->assertSessionHasErrors(['cart' => 'Keranjang masih kosong.']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_data_is_validated(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), [
                'customer_name' => '',
                'phone' => '12345',
                'email' => 'bukan-email',
                'delivery_type' => 'pickup',
                'bank' => 'bca',
                'expected_total' => 0,
            ])
            ->assertSessionHasErrors(['customer_name', 'phone', 'email']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_delivery_option_is_not_available_yet(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['delivery_type' => 'delivery']))
            ->assertSessionHasErrors('delivery_type');
    }

    public function test_phone_with_country_code_is_normalized(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['phone' => '+62 812-3456-7890', 'expected_total' => 5000000]));

        $this->assertSame('081234567890', Order::sole()->phone);
    }

    public function test_checkout_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('checkout.store'), $this->validPayload())->assertRedirect();
        }

        $this->post(route('checkout.store'), $this->validPayload())->assertTooManyRequests();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'customer_name' => 'Budi Santoso',
            'phone' => '0812 3456 7890',
            'email' => 'Budi@Example.com',
            'delivery_type' => 'pickup',
            'bank' => 'bca',
            'expected_total' => 0,
            ...$overrides,
        ];
    }
}
