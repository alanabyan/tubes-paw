<?php

namespace Tests\Feature\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\Lalamove;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CourierBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-15 10:00:00');

        config([
            'services.lalamove.api_key' => 'pk_test_key',
            'services.lalamove.api_secret' => 'sk_test_secret',
            'services.lalamove.base_url' => 'https://rest.sandbox.lalamove.com',
            'services.warehouse.contact_name' => 'Gudang Fakoe Kopi',
            'services.warehouse.contact_phone' => '0811-2222-3333',
        ]);

        $this->admin = User::factory()->create();
        $this->order = Order::factory()->paid()->delivery(77600)->create([
            'code' => 'FK-261215-ANTAR',
            'customer_name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);
        Delivery::factory()->for($this->order)->create([
            'dropoff_address' => 'Jl. Merdeka Utara No. 1, Jakarta',
            'dropoff_lat' => -6.1753924,
            'dropoff_lng' => 106.8271528,
            'service_type' => 'MPV',
        ]);
    }

    public function test_admin_sees_actual_fee_and_difference_before_booking(): void
    {
        Http::fake(['rest.sandbox.lalamove.com/v3/quotations' => $this->quotationResponse('Q-1', '90000')]);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $this->order))
            ->assertSee('data-order-action="courier"', false)
            ->assertSee('Cek ongkir aktual')
            ->assertDontSee('data-courier-quote', false);

        $this->post(route('admin.orders.courier.quote', $this->order))
            ->assertRedirect(route('admin.orders.show', $this->order))
            ->assertSessionHas('courier_quotes.FK-261215-ANTAR.quotation_id', 'Q-1');

        $this->get(route('admin.orders.show', $this->order))
            ->assertSee('data-courier-quote', false)
            ->assertSeeInOrder(['12.400', 'lebih mahal dari yang dibayar pelanggan', 'Biaya sekarang', '90.000', 'Dibayar pelanggan', '77.600'])
            ->assertSee('Harga berlaku sampai 10.05 WIB')
            ->assertSee('Pesan kurir sekarang');

        Http::assertSent(fn (Request $request): bool => $request['data']['serviceType'] === 'MPV'
            && $request['data']['stops'][1]['coordinates'] === ['lat' => '-6.1753924', 'lng' => '106.8271528']);
        $this->assertSame(DeliveryStatus::NotBooked, $this->order->delivery->fresh()->status);
    }

    public function test_booking_uses_quotation_seen_by_admin(): void
    {
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => $this->quotationResponse('Q-1', '90000'),
            'rest.sandbox.lalamove.com/v3/orders' => $this->orderResponse('Q-1', '90000'),
        ]);

        $this->actingAs($this->admin)->post(route('admin.orders.courier.quote', $this->order));

        $this->post(route('admin.orders.courier.book', $this->order))
            ->assertRedirect(route('admin.orders.show', $this->order))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('courier_quotes.FK-261215-ANTAR');

        $delivery = $this->order->delivery->fresh();
        $this->assertSame('Q-1', $delivery->lalamove_quotation_id);
        $this->assertSame('LLM-ORDER-1', $delivery->lalamove_order_id);
        $this->assertSame(90000, $delivery->fee);
        $this->assertSame('https://share.sandbox.lalamove.com?ID=1', $delivery->share_link);
        $this->assertSame(DeliveryStatus::AssigningDriver, $delivery->status);
        $this->assertSame($this->admin->id, $delivery->booked_by);
        $this->assertSame(OrderStatus::Shipping, $this->order->fresh()->status);
        $this->assertSame(77600, $this->order->fresh()->delivery_fee);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://rest.sandbox.lalamove.com/v3/orders'
            && $request['data']['quotationId'] === 'Q-1'
            && $request['data']['sender'] === ['stopId' => 'S-1', 'name' => 'Gudang Fakoe Kopi', 'phone' => '+6281122223333']
            && $request['data']['recipients'][0]['stopId'] === 'S-2'
            && $request['data']['recipients'][0]['name'] === 'Budi Santoso'
            && $request['data']['recipients'][0]['phone'] === '+6281234567890'
            && $request['data']['metadata'] === ['orderCode' => 'FK-261215-ANTAR']);

        $this->get(route('admin.orders.show', $this->order))
            ->assertSee('Kurir sudah dipesan oleh '.$this->admin->name)
            ->assertSee('LLM-ORDER-1')
            ->assertSee('https://share.sandbox.lalamove.com?ID=1')
            ->assertDontSee('data-order-action="courier"', false);
    }

    public function test_booking_without_checked_fee_requests_new_quotation(): void
    {
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => $this->quotationResponse('Q-FRESH', '80000'),
            'rest.sandbox.lalamove.com/v3/orders' => $this->orderResponse('Q-FRESH', '80000'),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.courier.book', $this->order))
            ->assertSessionHasNoErrors();

        $this->assertSame('Q-FRESH', $this->order->delivery->fresh()->lalamove_quotation_id);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/v3/orders') && $request['data']['quotationId'] === 'Q-FRESH');
    }

    public function test_expired_quotation_is_replaced_before_booking(): void
    {
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => Http::sequence()
                ->push($this->quotationBody('Q-OLD', '90000'), 201)
                ->push($this->quotationBody('Q-NEW', '95000'), 201),
            'rest.sandbox.lalamove.com/v3/orders' => $this->orderResponse('Q-NEW', '95000'),
        ]);

        $this->actingAs($this->admin)->post(route('admin.orders.courier.quote', $this->order));

        // Quotation berlaku 5 menit; sisa kurang dari 1 menit dianggap kedaluwarsa.
        Carbon::setTestNow(now()->addMinutes(4)->addSeconds(30));

        $this->post(route('admin.orders.courier.book', $this->order))->assertSessionHasNoErrors();

        $delivery = $this->order->delivery->fresh();
        $this->assertSame('Q-NEW', $delivery->lalamove_quotation_id);
        $this->assertSame(95000, $delivery->fee);
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/v3/orders') && $request['data']['quotationId'] === 'Q-OLD');
    }

    public function test_quotation_rejected_as_expired_by_lalamove_is_retried_once(): void
    {
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => Http::sequence()
                ->push($this->quotationBody('Q-1', '90000'), 201)
                ->push($this->quotationBody('Q-2', '91000'), 201),
            'rest.sandbox.lalamove.com/v3/orders' => Http::sequence()
                ->push(['errors' => [['id' => 'ERR_QUOTATION_EXPIRED', 'message' => 'Quotation expired']]], 422)
                ->push($this->orderBody('Q-2', '91000'), 201),
        ]);

        $this->actingAs($this->admin)->post(route('admin.orders.courier.quote', $this->order));
        $this->post(route('admin.orders.courier.book', $this->order))->assertSessionHasNoErrors();

        $this->assertSame('Q-2', $this->order->delivery->fresh()->lalamove_quotation_id);
        $this->assertSame(OrderStatus::Shipping, $this->order->fresh()->status);
    }

    public function test_lalamove_rejection_leaves_order_unchanged(): void
    {
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => $this->quotationResponse('Q-1', '90000'),
            'rest.sandbox.lalamove.com/v3/orders' => Http::response(['errors' => [['id' => 'ERR_INVALID_PHONE_NUMBER']]], 422),
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $this->order))
            ->post(route('admin.orders.courier.book', $this->order))
            ->assertRedirect(route('admin.orders.show', $this->order))
            ->assertSessionHasErrors('courier');

        $delivery = $this->order->delivery->fresh();
        $this->assertNull($delivery->lalamove_order_id);
        $this->assertSame(DeliveryStatus::NotBooked, $delivery->status);
        $this->assertSame(OrderStatus::Paid, $this->order->fresh()->status);
    }

    public function test_quote_failure_is_reported(): void
    {
        Http::fake(['rest.sandbox.lalamove.com/*' => Http::response(['errors' => [['id' => 'ERR_OUT_OF_SERVICE_AREA']]], 422)]);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $this->order))
            ->post(route('admin.orders.courier.quote', $this->order))
            ->assertSessionHasErrors('courier')
            ->assertSessionMissing('courier_quotes.FK-261215-ANTAR');
    }

    public function test_courier_cannot_be_booked_twice_or_for_unpaid_order(): void
    {
        Http::fake();
        $this->order->delivery->update(['status' => DeliveryStatus::AssigningDriver, 'lalamove_order_id' => 'LLM-1']);
        $this->order->update(['status' => OrderStatus::Shipping]);

        $unpaid = Order::factory()->delivery()->create(['status' => OrderStatus::PendingPayment]);
        Delivery::factory()->for($unpaid)->create();

        $pickup = Order::factory()->paid()->create();

        foreach ([$this->order, $unpaid, $pickup] as $order) {
            $this->actingAs($this->admin)
                ->from(route('admin.orders.show', $order))
                ->post(route('admin.orders.courier.book', $order))
                ->assertSessionHasErrors('courier');

            $this->post(route('admin.orders.courier.quote', $order))->assertSessionHasErrors('courier');
        }

        Http::assertNothingSent();
        $this->assertSame('LLM-1', $this->order->delivery->fresh()->lalamove_order_id);
    }

    public function test_courier_can_be_rebooked_after_lalamove_cancellation(): void
    {
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => $this->quotationResponse('Q-2', '85000'),
            'rest.sandbox.lalamove.com/v3/orders' => Http::response([...$this->orderBody('Q-2', '85000'), 'data' => [...$this->orderBody('Q-2', '85000')['data'], 'orderId' => 'LLM-ORDER-2']], 201),
        ]);
        $this->order->update(['status' => OrderStatus::Shipping]);
        $this->order->delivery->update(['status' => DeliveryStatus::Canceled, 'lalamove_order_id' => 'LLM-ORDER-1', 'driver_name' => 'Agus Driver']);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.courier.book', $this->order))
            ->assertSessionHasNoErrors();

        $delivery = $this->order->delivery->fresh();
        $this->assertSame('LLM-ORDER-2', $delivery->lalamove_order_id);
        $this->assertSame(DeliveryStatus::AssigningDriver, $delivery->status);
        $this->assertSame(85000, $delivery->fee);
        $this->assertNull($delivery->driver_name);
        $this->assertSame(OrderStatus::Shipping, $this->order->fresh()->status);
    }

    public function test_booking_requires_warehouse_contact_phone(): void
    {
        Http::fake();
        config(['services.warehouse.contact_phone' => null]);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $this->order))
            ->post(route('admin.orders.courier.quote', $this->order))
            ->assertSessionHasErrors(['courier' => 'No. HP kontak gudang belum diatur (WAREHOUSE_CONTACT_PHONE). Lalamove membutuhkannya untuk driver.']);

        Http::assertNothingSent();
    }

    public function test_only_admin_can_book_courier(): void
    {
        Http::fake();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.orders.courier.quote', $this->order))->assertForbidden();
        $this->actingAs($owner)->post(route('admin.orders.courier.book', $this->order))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_customer_sees_tracking_link_while_shipping(): void
    {
        $this->order->update(['status' => OrderStatus::Shipping]);
        $this->order->delivery->update(['status' => DeliveryStatus::AssigningDriver, 'lalamove_order_id' => 'LLM-ORDER-1', 'share_link' => 'https://share.sandbox.lalamove.com?ID=1']);

        $this->withSession(['orders.accessible' => [$this->order->code]])
            ->get(route('orders.show', $this->order->code))
            ->assertOk()
            ->assertSee('Sedang diantar')
            ->assertSee('Lacak pengiriman')
            ->assertSee(route('orders.tracking', $this->order->code))
            ->assertSee('Lalamove Mobil MPV, mencari driver')
            ->assertDontSee('Kurir Lalamove dipesan oleh admin setelah pembayaran diterima.');
    }

    public function test_phone_is_converted_to_international_format(): void
    {
        $this->assertSame('+6281234567890', Lalamove::toE164('081234567890'));
        $this->assertSame('+6281234567890', Lalamove::toE164('0812-3456-7890'));
        $this->assertSame('+6281234567890', Lalamove::toE164('+62 812 3456 7890'));
    }

    private function quotationResponse(string $quotationId, string $total): mixed
    {
        return Http::response($this->quotationBody($quotationId, $total), 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function quotationBody(string $quotationId, string $total): array
    {
        return [
            'data' => [
                'quotationId' => $quotationId,
                'expiresAt' => now()->addMinutes(5)->utc()->toIso8601ZuluString(),
                'stops' => [['stopId' => 'S-1'], ['stopId' => 'S-2']],
                'priceBreakdown' => ['total' => $total, 'currency' => 'IDR'],
            ],
        ];
    }

    private function orderResponse(string $quotationId, string $total): mixed
    {
        return Http::response($this->orderBody($quotationId, $total), 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderBody(string $quotationId, string $total): array
    {
        return [
            'data' => [
                'orderId' => 'LLM-ORDER-1',
                'quotationId' => $quotationId,
                'priceBreakdown' => ['total' => $total, 'currency' => 'IDR'],
                'driverId' => '',
                'shareLink' => 'https://share.sandbox.lalamove.com?ID=1',
                'status' => 'ASSIGNING_DRIVER',
            ],
        ];
    }
}
