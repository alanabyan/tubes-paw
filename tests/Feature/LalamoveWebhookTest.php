<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Notifications\CourierNeedsAttentionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LalamoveWebhookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Body dan signature dari JSON.stringify di Node (cara Lalamove menandatangani),
     * dengan secret sk_test_secret dan path /lalamove/webhook.
     */
    private const SIGNED_DRIVER_ASSIGNED = '{"apiKey":"pk_test_key","timestamp":1797304380,"signature":"499c97b7b0bec52fa976f3d03fae75cb6b129ff79cc982e87c0b434bfef99c97","eventId":"EVT-DRIVER-1","eventType":"DRIVER_ASSIGNED","eventVersion":"v3","data":{"driver":{"driverId":"79973","phone":"+6281299998888","name":"Agus Driver","photo":"","plateNumber":"B 1**4 XY"},"location":{"lng":106.82715560999996,"lat":-6.175277319999994},"order":{"orderId":"LLM-ORDER-1"},"updatedAt":"2026-12-15T03:13:00.00Z"}}';

    private const SIGNED_STATUS_ON_GOING = '{"apiKey":"pk_test_key","timestamp":1797304500,"signature":"e2742b7d7aff2c4b38012ab83051d8e1636c822e6757aae28303acfb766d1c4c","eventId":"EVT-STATUS-1","eventType":"ORDER_STATUS_CHANGED","eventVersion":"v3","data":{"order":{"orderId":"LLM-ORDER-1","scheduleAt":"2026-12-15T03:10:00.00Z","shareLink":"https://share.sandbox.lalamove.com?ID100261215&lang=id_ID&sign=c034/78c&source=api_wrapper","market":"ID_JKT","createdAt":"2026-12-15T03:10:00.00Z","driverId":"79973","previousStatus":"ASSIGNING_DRIVER","status":"ON_GOING","note":"Gudang “Fakoe” — pintu 2"},"updatedAt":"2026-12-15T03:15:00.00Z"}}';

    private Order $order;

    private Delivery $delivery;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.lalamove.api_key' => 'pk_test_key',
            'services.lalamove.api_secret' => 'sk_test_secret',
            'services.lalamove.base_url' => 'https://rest.sandbox.lalamove.com',
        ]);

        $this->order = Order::factory()->paid()->delivery()->create(['code' => 'FK-261215-ANTAR', 'status' => OrderStatus::Shipping]);
        $this->delivery = Delivery::factory()->for($this->order)->create([
            'lalamove_order_id' => 'LLM-ORDER-1',
            'status' => DeliveryStatus::AssigningDriver,
            'share_link' => 'https://share.sandbox.lalamove.com?ID=lama',
        ]);
    }

    public function test_empty_connection_test_from_lalamove_gets_200(): void
    {
        $this->postRaw('')->assertOk();
        $this->postJson(route('lalamove.webhook'), [])->assertOk();

        $this->assertDatabaseCount('delivery_tracking_logs', 0);
    }

    public function test_driver_assigned_signed_by_lalamove_is_saved(): void
    {
        $this->postRaw(self::SIGNED_DRIVER_ASSIGNED)->assertOk()->assertJson(['message' => 'OK']);

        $delivery = $this->delivery->fresh();
        $this->assertSame('Agus Driver', $delivery->driver_name);
        $this->assertSame('+6281299998888', $delivery->driver_phone);
        $this->assertSame('B 1**4 XY', $delivery->plate);

        $log = $delivery->trackingLogs()->sole();
        $this->assertSame('DRIVER_ASSIGNED', $log->status);
        $this->assertSame('-6.1752773', $log->lat);
        $this->assertSame('106.8271556', $log->lng);
        $this->assertSame('EVT-DRIVER-1', $log->raw_payload['eventId']);
        $this->assertSame('2026-12-15 10:13:00', $log->logged_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }

    public function test_status_change_signed_by_lalamove_updates_delivery(): void
    {
        $this->fakeDriverApi();

        $this->postRaw(self::SIGNED_STATUS_ON_GOING)->assertOk();

        $delivery = $this->delivery->fresh();
        $this->assertSame(DeliveryStatus::OnGoing, $delivery->status);
        $this->assertSame('https://share.sandbox.lalamove.com?ID100261215&lang=id_ID&sign=c034/78c&source=api_wrapper', $delivery->share_link);
        $this->assertSame('ON_GOING', $delivery->trackingLogs()->sole()->status);
        $this->assertSame(OrderStatus::Shipping, $this->order->fresh()->status);
    }

    public function test_tampered_or_foreign_webhook_is_rejected(): void
    {
        $tampered = str_replace('"status":"ON_GOING"', '"status":"COMPLETED"', self::SIGNED_STATUS_ON_GOING);
        $this->postRaw($tampered)->assertUnauthorized();

        config(['services.lalamove.api_key' => 'pk_other_key']);
        $this->postRaw(self::SIGNED_STATUS_ON_GOING)->assertUnauthorized();

        $this->assertSame(DeliveryStatus::AssigningDriver, $this->delivery->fresh()->status);
        $this->assertSame(OrderStatus::Shipping, $this->order->fresh()->status);
        $this->assertDatabaseCount('delivery_tracking_logs', 0);
    }

    public function test_driver_is_fetched_from_api_when_driver_assigned_event_is_missing(): void
    {
        $this->fakeDriverApi();

        $this->sendSigned([
            'eventId' => 'EVT-ONGOING',
            'eventType' => 'ORDER_STATUS_CHANGED',
            'data' => ['order' => ['orderId' => 'LLM-ORDER-1', 'driverId' => '79977', 'status' => 'ON_GOING'], 'updatedAt' => '2026-12-15T03:15:00.00Z'],
        ])->assertOk();

        $delivery = $this->delivery->fresh();
        $this->assertSame(DeliveryStatus::OnGoing, $delivery->status);
        $this->assertSame('TestDriver 88884', $delivery->driver_name);
        $this->assertSame('+6288888884', $delivery->driver_phone);
        $this->assertSame('**751947*', $delivery->plate);
        Http::assertSent(fn ($request): bool => $request->method() === 'GET'
            && $request->url() === 'https://rest.sandbox.lalamove.com/v3/orders/LLM-ORDER-1/drivers/79977');
    }

    public function test_driver_api_failure_does_not_block_status_update(): void
    {
        Http::fake(['rest.sandbox.lalamove.com/*' => Http::response(['errors' => [['id' => 'ERR_FORBIDDEN']]], 403)]);

        $this->sendSigned([
            'eventId' => 'EVT-ONGOING',
            'eventType' => 'ORDER_STATUS_CHANGED',
            'data' => ['order' => ['orderId' => 'LLM-ORDER-1', 'driverId' => '79977', 'status' => 'ON_GOING'], 'updatedAt' => '2026-12-15T03:15:00.00Z'],
        ])->assertOk();

        $this->assertSame(DeliveryStatus::OnGoing, $this->delivery->fresh()->status);
        $this->assertNull($this->delivery->fresh()->driver_name);
    }

    public function test_event_time_comes_from_timestamp_not_sandbox_updated_at(): void
    {
        // Sandbox mengirim jam lokal berakhiran Z dan hanya sampai menit; timestamp yang benar.
        $this->sendSigned([
            'eventId' => 'EVT-SANDBOX',
            'eventType' => 'ORDER_STATUS_CHANGED',
            'data' => ['order' => ['orderId' => 'LLM-ORDER-1', 'status' => 'ASSIGNING_DRIVER'], 'updatedAt' => '2026-12-15T16:10.00Z'],
        ], timestamp: 1797325854);

        $this->assertSame('2026-12-15 16:10:54', $this->delivery->trackingLogs()->sole()->logged_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }

    public function test_same_event_twice_is_logged_once(): void
    {
        $this->fakeDriverApi();
        $this->postRaw(self::SIGNED_STATUS_ON_GOING)->assertOk();
        $this->postRaw(self::SIGNED_STATUS_ON_GOING)->assertOk();

        $this->assertSame(1, $this->delivery->trackingLogs()->count());
    }

    public function test_completed_marks_order_delivered(): void
    {
        $this->sendStatus('PICKED_UP', '2026-12-15T03:30:00.00Z');
        $this->assertSame(DeliveryStatus::PickedUp, $this->delivery->fresh()->status);

        $this->sendStatus('COMPLETED', '2026-12-15T04:00:00.00Z')->assertOk();

        $this->assertSame(DeliveryStatus::Completed, $this->delivery->fresh()->status);
        $this->assertSame(OrderStatus::Delivered, $this->order->fresh()->status);
    }

    public function test_late_older_event_is_logged_but_does_not_roll_status_back(): void
    {
        $this->sendStatus('PICKED_UP', '2026-12-15T03:30:00.00Z');
        $this->sendStatus('ON_GOING', '2026-12-15T03:15:00.00Z', 'EVT-LATE');

        $this->assertSame(DeliveryStatus::PickedUp, $this->delivery->fresh()->status);
        $this->assertSame(2, $this->delivery->trackingLogs()->count());
    }

    public function test_driver_rejection_clears_driver_while_searching_again(): void
    {
        $this->delivery->update(['status' => DeliveryStatus::OnGoing, 'driver_name' => 'Agus Driver', 'plate' => 'B 1**4 XY']);

        $this->sendStatus('ASSIGNING_DRIVER', '2026-12-15T03:20:00.00Z');

        $delivery = $this->delivery->fresh();
        $this->assertSame(DeliveryStatus::AssigningDriver, $delivery->status);
        $this->assertNull($delivery->driver_name);
        $this->assertNull($delivery->plate);
    }

    public function test_canceled_courier_notifies_admins_and_can_be_rebooked(): void
    {
        Notification::fake();
        $admin = User::factory()->create();

        $this->sendStatus('CANCELED', '2026-12-15T03:20:00.00Z');
        $this->sendStatus('CANCELED', '2026-12-15T03:21:00.00Z', 'EVT-CANCEL-2');

        $this->assertSame(DeliveryStatus::Canceled, $this->delivery->fresh()->status);
        $this->assertSame(OrderStatus::Shipping, $this->order->fresh()->status);
        Notification::assertSentToTimes($admin, CourierNeedsAttentionNotification::class, 1);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $this->order))
            ->assertSee('Pesan ulang kurir Lalamove')
            ->assertSee('Order Lalamove sebelumnya dibatalkan');
    }

    public function test_replaced_order_follows_new_lalamove_order_id(): void
    {
        $this->delivery->update(['status' => DeliveryStatus::Canceled, 'driver_name' => 'Agus Driver']);

        $this->sendSigned([
            'eventId' => 'EVT-REPLACED',
            'eventType' => 'ORDER_REPLACED',
            'data' => ['order' => ['orderId' => 'LLM-ORDER-2'], 'prevOrderId' => 'LLM-ORDER-1', 'updatedAt' => '2026-12-15T03:40:00.00Z'],
        ])->assertOk();

        $delivery = $this->delivery->fresh();
        $this->assertSame('LLM-ORDER-2', $delivery->lalamove_order_id);
        $this->assertSame(DeliveryStatus::AssigningDriver, $delivery->status);
        $this->assertNull($delivery->driver_name);

        $this->sendStatus('ON_GOING', '2026-12-15T03:45:00.00Z', 'EVT-NEW', 'LLM-ORDER-2');
        $this->assertSame(DeliveryStatus::OnGoing, $delivery->fresh()->status);
    }

    public function test_event_for_unknown_order_is_ignored(): void
    {
        $this->sendStatus('ON_GOING', '2026-12-15T03:15:00.00Z', 'EVT-X', 'LLM-BUKAN-KITA')
            ->assertOk()
            ->assertJson(['message' => 'Ignored.']);

        $this->assertDatabaseCount('delivery_tracking_logs', 0);
    }

    public function test_tracking_is_shown_to_customer_and_admin(): void
    {
        $this->postRaw(self::SIGNED_DRIVER_ASSIGNED);
        $this->postRaw(self::SIGNED_STATUS_ON_GOING);
        $this->sendSigned([
            'eventId' => 'EVT-AMOUNT',
            'eventType' => 'ORDER_AMOUNT_CHANGED',
            'data' => ['order' => ['orderId' => 'LLM-ORDER-1'], 'updatedAt' => '2026-12-15T03:16:00.00Z'],
        ]);

        $this->withSession(['orders.accessible' => [$this->order->code]])
            ->get(route('orders.show', $this->order->code))
            ->assertOk()
            ->assertSee('Pelacakan kurir')
            ->assertSee('Agus Driver')
            ->assertSee('B 1**4 XY')
            ->assertSee('Lacak posisi driver di peta')
            ->assertSeeInOrder(['Driver menuju lokasi', '15 Des 2026, 10:15 WIB', 'Driver ditugaskan', '15 Des 2026, 10:13 WIB'])
            ->assertDontSee('Biaya order berubah');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.show', $this->order))
            ->assertSee('Biaya order berubah')
            ->assertSee('-6.1752773, 106.8271556');
    }

    public function test_command_registers_webhook_url(): void
    {
        Http::fake(['rest.sandbox.lalamove.com/v3/webhook' => Http::response(['data' => ['url' => 'https://fakoe.example/lalamove/webhook']])]);
        config(['services.lalamove.base_url' => 'https://rest.sandbox.lalamove.com']);

        $this->artisan('lalamove:webhook', ['url' => 'https://fakoe.example/lalamove/webhook'])
            ->expectsOutputToContain('Webhook Lalamove terdaftar: https://fakoe.example/lalamove/webhook')
            ->assertSuccessful();

        Http::assertSent(fn ($request): bool => $request->method() === 'PATCH'
            && $request['data']['url'] === 'https://fakoe.example/lalamove/webhook');

        $this->artisan('lalamove:webhook', ['url' => 'http://localhost/lalamove/webhook'])->assertFailed();
    }

    private function fakeDriverApi(): void
    {
        Http::fake(['rest.sandbox.lalamove.com/v3/orders/*/drivers/*' => Http::response([
            'data' => ['driverId' => '79977', 'name' => 'TestDriver 88884', 'phone' => '+6288888884', 'plateNumber' => '**751947*'],
        ])]);
    }

    private function postRaw(string $body): TestResponse
    {
        return $this->call('POST', route('lalamove.webhook'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], $body);
    }

    private function sendStatus(string $status, string $updatedAt, ?string $eventId = null, string $orderId = 'LLM-ORDER-1'): TestResponse
    {
        return $this->sendSigned([
            'eventId' => $eventId ?? "EVT-{$status}",
            'eventType' => 'ORDER_STATUS_CHANGED',
            'data' => ['order' => ['orderId' => $orderId, 'status' => $status], 'updatedAt' => $updatedAt],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendSigned(array $payload, ?int $timestamp = null): TestResponse
    {
        // Lalamove mengurutkan event lewat timestamp (detik); di test diturunkan dari updatedAt.
        $timestamp ??= Carbon::parse($payload['data']['updatedAt'])->getTimestamp();
        $data = json_encode($payload['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', "{$timestamp}\r\nPOST\r\n/lalamove/webhook\r\n\r\n{$data}", 'sk_test_secret');

        return $this->postRaw(json_encode([
            'apiKey' => 'pk_test_key',
            'timestamp' => $timestamp,
            'signature' => $signature,
            'eventVersion' => 'v3',
            ...$payload,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
