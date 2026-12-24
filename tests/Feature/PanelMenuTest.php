<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RestockStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\PanelWorkCounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menu_counts_orders_and_restocks_waiting_for_the_admin(): void
    {
        Order::factory()->create(['status' => OrderStatus::Paid]);
        Order::factory()->create(['status' => OrderStatus::NeedsRefund]);
        Order::factory()->create(['status' => OrderStatus::Shipping]);
        Order::factory()->create(['status' => OrderStatus::ReadyForPickup]);

        StockAlert::factory()->create();
        $alertInProgress = StockAlert::factory()->create();
        RestockRequest::factory()->create(['product_id' => $alertInProgress->product_id, 'status' => RestockStatus::Pending]);
        RestockRequest::factory()->create(['status' => RestockStatus::Approved]);

        $this->assertSame(
            ['admin.orders.index' => 2, 'admin.restocks.index' => 2],
            app(PanelWorkCounts::class)->forUser(User::factory()->create()),
        );
    }

    public function test_owner_menu_shows_pending_restocks_and_hides_zero(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('owner.dashboard'))->assertDontSee('data-work-count', false);

        RestockRequest::factory()->count(2)->create(['status' => RestockStatus::Pending]);

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertSee('data-work-count="owner.restocks.index">2<', false);
    }

    public function test_current_menu_item_is_marked(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('admin.products.create'))->assertOk();

        $this->assertMatchesRegularExpression('/panel-nav__link is-active"\s+aria-current="page"\s*>.*?Produk/s', $response->getContent());
        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="page"'));
    }

    public function test_dashboard_tells_when_a_low_stock_product_is_already_being_restocked(): void
    {
        $product = Product::factory()->create(['stock_kg' => 80, 'min_stock_kg' => 100]);
        StockAlert::factory()->for($product)->create();
        $restock = RestockRequest::factory()->for($product)->create(['requested_kg' => 300, 'status' => RestockStatus::Pending]);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertSee('Restok 300 kg sudah diajukan, menunggu persetujuan owner.')
            ->assertDontSee('Ajukan restok');

        $restock->update(['status' => RestockStatus::Approved]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertSee('Restok 300 kg sudah disetujui, menunggu barang datang.');
    }
}
