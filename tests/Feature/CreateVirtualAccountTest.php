<?php

namespace Tests\Feature;

use App\Actions\CreateVirtualAccount;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\VirtualAccountBank;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateVirtualAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'SB-Mid-server-test', 'services.midtrans.is_production' => false]);
        Http::preventStrayRequests();
    }

    public function test_charge_request_follows_core_api_with_custom_expiry(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->fakeCharge(['va_numbers' => [['bank' => 'bni', 'va_number' => '9881234567']]]);
        $order = $this->pendingOrder(['total' => 7500000, 'expires_at' => now()->addHours(12)]);

        $payment = app(CreateVirtualAccount::class)->handle($order, VirtualAccountBank::Bni);

        Http::assertSent(function (Request $request) use ($order): bool {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:'))
                && $request['payment_type'] === 'bank_transfer'
                && $request['transaction_details'] === ['order_id' => $order->code.'-1', 'gross_amount' => 7500000]
                && $request['bank_transfer'] === ['bank' => 'bni']
                && $request['custom_expiry']['expiry_duration'] === 720
                && $request['custom_expiry']['unit'] === 'minute'
                && $request['custom_expiry']['order_time'] === '2026-12-14 10:00:00 +0700';
        });

        $this->assertSame('9881234567', $payment->va_number);
        $this->assertSame(VirtualAccountBank::Bni, $payment->bank);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
    }

    public function test_production_flag_uses_production_url(): void
    {
        config(['services.midtrans.is_production' => true]);
        Http::fake(['api.midtrans.com/v2/charge' => Http::response(['status_code' => '201', 'va_numbers' => [['va_number' => '111']]])]);

        app(CreateVirtualAccount::class)->handle($this->pendingOrder(), VirtualAccountBank::Bca);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.midtrans.com/v2/charge');
    }

    public function test_permata_va_number_is_read_from_its_own_field(): void
    {
        $this->fakeCharge(['permata_va_number' => '8562000111222']);

        $payment = app(CreateVirtualAccount::class)->handle($this->pendingOrder(), VirtualAccountBank::Permata);

        $this->assertSame('8562000111222', $payment->va_number);
    }

    public function test_existing_active_payment_is_reused(): void
    {
        $this->fakeCharge(['va_numbers' => [['va_number' => '111']]]);
        $order = $this->pendingOrder();
        $existing = Payment::factory()->for($order)->create(['expires_at' => $order->expires_at]);

        $payment = app(CreateVirtualAccount::class)->handle($order, VirtualAccountBank::Bca);

        $this->assertTrue($payment->is($existing));
        Http::assertNothingSent();
    }

    public function test_failed_charge_is_recorded_and_retry_uses_new_midtrans_order_id(): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/charge' => Http::sequence()
            ->push(['status_code' => '505', 'status_message' => 'Unable to create va_number'], 200)
            ->push(['status_code' => '201', 'va_numbers' => [['va_number' => '222']]])]);
        $order = $this->pendingOrder();

        try {
            app(CreateVirtualAccount::class)->handle($order, VirtualAccountBank::Bri);
            $this->fail('Charge gagal seharusnya melempar ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('bank', $exception->errors());
        }

        $this->assertDatabaseHas('payments', ['midtrans_order_id' => $order->code.'-1', 'status' => 'failed']);

        $payment = app(CreateVirtualAccount::class)->handle($order, VirtualAccountBank::Bri);

        $this->assertSame($order->code.'-2', $payment->midtrans_order_id);
        $this->assertSame('222', $payment->va_number);
    }

    public function test_order_that_is_no_longer_awaiting_payment_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(CreateVirtualAccount::class)->handle(
            $this->pendingOrder(['status' => OrderStatus::Expired]),
            VirtualAccountBank::Bca,
        );
    }

    public function test_order_about_to_expire_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(CreateVirtualAccount::class)->handle(
            $this->pendingOrder(['expires_at' => now()->addMinutes(5)]),
            VirtualAccountBank::Bca,
        );
    }

    public function test_missing_server_key_fails_without_calling_midtrans(): void
    {
        config(['services.midtrans.server_key' => null]);
        Http::fake();

        try {
            app(CreateVirtualAccount::class)->handle($this->pendingOrder(), VirtualAccountBank::Bca);
            $this->fail('Seharusnya gagal tanpa server key.');
        } catch (ValidationException) {
            Http::assertNothingSent();
        }
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function fakeCharge(array $body): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/charge' => Http::response(['status_code' => '201', 'transaction_status' => 'pending', ...$body])]);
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
