<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test',
            'services.midtrans.is_production' => false,
            'services.lalamove.api_key' => 'pk_test_key',
            'services.lalamove.api_secret' => 'sk_test_secret',
            'services.lalamove.base_url' => 'https://rest.sandbox.lalamove.com',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => Http::response([
                'data' => [
                    'quotationId' => '3412345678901234567',
                    'expiresAt' => '2026-12-14T03:10:00.00Z',
                    'serviceType' => 'MPV',
                    'stops' => [['stopId' => '1001'], ['stopId' => '1002']],
                    'priceBreakdown' => ['total' => '77600', 'currency' => 'IDR'],
                ],
            ], 201),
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

    public function test_guest_can_place_delivery_order_with_server_side_fee(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 150]])
            ->post(route('checkout.store'), $this->deliveryPayload(['expected_total' => 15077600]))
            ->assertSessionHasNoErrors();

        $order = Order::sole();

        $this->assertSame(DeliveryType::Delivery, $order->delivery_type);
        $this->assertSame(15000000, $order->subtotal);
        $this->assertSame(77600, $order->delivery_fee);
        $this->assertSame(15077600, $order->total);

        $delivery = $order->delivery;
        $this->assertSame('Jl. Merdeka Utara No. 1, Gambir, Jakarta Pusat', $delivery->dropoff_address);
        $this->assertSame('-6.1753924', $delivery->dropoff_lat);
        $this->assertSame('106.8271528', $delivery->dropoff_lng);
        $this->assertSame('MPV', $delivery->service_type);
        $this->assertSame(DeliveryStatus::NotBooked, $delivery->status);
        $this->assertNull($delivery->lalamove_order_id);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://rest.sandbox.lalamove.com/v3/quotations'
            && $request['data']['serviceType'] === 'MPV'
            && $request['data']['stops'][1]['coordinates'] === ['lat' => '-6.1753924', 'lng' => '106.8271528']
            && str_starts_with($request->header('Authorization')[0], 'hmac pk_test_key:')
            && $request->header('Market')[0] === 'ID');
    }

    public function test_larger_order_uses_larger_vehicle(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 1000, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 500]])
            ->post(route('checkout.store'), $this->deliveryPayload(['expected_total' => 50077600]))
            ->assertSessionHasNoErrors();

        $this->assertSame('VAN', Order::sole()->delivery->service_type);
    }

    public function test_pickup_order_has_no_delivery_row(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['expected_total' => 5000000, 'dropoff_lat' => '-6.17']));

        $this->assertNull(Order::sole()->delivery);
        $this->assertDatabaseCount('deliveries', 0);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'lalamove'));
    }

    public function test_delivery_order_requires_map_point_and_address(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->validPayload(['delivery_type' => 'delivery']))
            ->assertSessionHasErrors(['dropoff_lat', 'dropoff_lng', 'dropoff_address']);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->deliveryPayload(['dropoff_lat' => '40.71', 'dropoff_lng' => '-74.00']))
            ->assertSessionHasErrors(['dropoff_lat', 'dropoff_lng']);

        $this->assertDatabaseCount('orders', 0);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'lalamove'));
    }

    public function test_delivery_is_rejected_when_fee_changed_since_page_was_opened(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->deliveryPayload(['expected_total' => 5050000]))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_delivery_is_rejected_when_lalamove_fails(): void
    {
        config(['services.lalamove.api_key' => null]);

        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->post(route('checkout.store'), $this->deliveryPayload(['expected_total' => 5077600]))
            ->assertSessionHasErrors('delivery');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_delivery_is_rejected_when_order_exceeds_largest_vehicle(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 9000, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 8001]])
            ->post(route('checkout.store'), $this->deliveryPayload())
            ->assertSessionHasErrors('delivery');

        $this->assertDatabaseCount('orders', 0);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'lalamove'));
    }

    public function test_checkout_page_disables_delivery_when_order_exceeds_largest_vehicle(): void
    {
        $product = Product::factory()->create(['stock_kg' => 9000, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 8001]])
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="delivery" disabled', false)
            ->assertSee('melebihi muatan kendaraan Lalamove terbesar')
            ->assertDontSee('data-delivery-map', false);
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

    public function test_checkout_page_shows_pay_button_with_total_and_optional_address_fields(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 150]])
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSeeText('Bayar Rp 15.000.000')
            ->assertSee('name="dropoff_building"', false)
            ->assertSee('name="dropoff_unit"', false)
            ->assertSee('name="dropoff_note"', false);
    }

    public function test_building_unit_and_courier_note_are_joined_into_the_delivery_address(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 150]])
            ->post(route('checkout.store'), $this->deliveryPayload([
                'expected_total' => 15077600,
                'dropoff_building' => 'Blok B',
                'dropoff_unit' => 'No. 12',
                'dropoff_note' => 'Pagar hitam',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'Jl. Merdeka Utara No. 1, Gambir, Jakarta Pusat, Blok B, No. 12. Catatan: Pagar hitam',
            Order::sole()->delivery->dropoff_address,
        );
    }

    public function test_compose_address_skips_empty_parts(): void
    {
        $this->assertSame('Jl. A 1', CheckoutRequest::composeAddress('Jl. A 1'));
        $this->assertSame('Jl. A 1, Unit 8', CheckoutRequest::composeAddress('Jl. A 1', '', 'Unit 8'));
        $this->assertSame('Jl. A 1. Catatan: telepon dulu', CheckoutRequest::composeAddress('Jl. A 1', note: 'telepon dulu'));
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function deliveryPayload(array $overrides = []): array
    {
        return $this->validPayload([
            'delivery_type' => 'delivery',
            'dropoff_lat' => '-6.1753924',
            'dropoff_lng' => '106.8271528',
            'dropoff_address' => 'Jl. Merdeka Utara No. 1, Gambir, Jakarta Pusat',
            ...$overrides,
        ]);
    }
}
