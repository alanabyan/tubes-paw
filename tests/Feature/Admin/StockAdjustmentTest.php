<?php

namespace Tests\Feature\Admin;

use App\Actions\ApplyStockMovement;
use App\Enums\OrderStatus;
use App\Enums\StockAlertStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_stock_page_shows_physical_reserved_and_available_stock(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500]);
        OrderItem::factory()
            ->for(Order::factory()->state(['status' => OrderStatus::PendingPayment, 'expires_at' => now()->addHours(5)]))
            ->for($product)
            ->create(['qty_kg' => 120]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.stock', $product))
            ->assertOk()
            ->assertSeeInOrder(['Stok fisik di gudang', '500 kg', 'Direservasi', '120 kg', 'Tersedia untuk dijual', '380 kg']);
    }

    public function test_stock_page_lists_movements_newest_first(): void
    {
        $product = Product::factory()->create(['stock_kg' => 0]);
        app(ApplyStockMovement::class)->handle($product, 500, StockMovementType::Restock, $this->admin, 'Restok #1 dari CV A');
        app(ApplyStockMovement::class)->handle($product, -120, StockMovementType::Sale, note: 'Pesanan FK-261215-ABCDE');

        $this->actingAs($this->admin)
            ->get(route('admin.products.stock', $product))
            ->assertSeeInOrder(['Penjualan', '−120 kg', 'Pesanan FK-261215-ABCDE', 'Sistem', 'Restok', '+500 kg', 'Restok #1 dari CV A', $this->admin->name]);
    }

    public function test_admin_can_reduce_stock_with_reason(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_stock_kg' => 100]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.adjust', $product), ['direction' => 'out', 'qty_kg' => 12.5, 'note' => 'Stock opname, 1 karung rusak'])
            ->assertRedirect(route('admin.products.stock', $product))
            ->assertSessionHas('status');

        $this->assertEquals(487.5, $product->fresh()->stock_kg);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $this->admin->id,
            'type' => 'adjustment',
            'qty_kg' => -12.5,
            'note' => 'Stock opname, 1 karung rusak',
        ]);
    }

    public function test_admin_can_increase_stock(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.adjust', $product), ['direction' => 'in', 'qty_kg' => 30, 'note' => 'Selisih hitung fisik']);

        $this->assertEquals(530, $product->fresh()->stock_kg);
    }

    public function test_stock_cannot_be_reduced_below_zero(): void
    {
        $product = Product::factory()->create(['stock_kg' => 10]);

        $this->actingAs($this->admin)
            ->from(route('admin.products.stock', $product))
            ->post(route('admin.products.stock.adjust', $product), ['direction' => 'out', 'qty_kg' => 11, 'note' => 'Koreksi'])
            ->assertRedirect(route('admin.products.stock', $product))
            ->assertSessionHasErrors(['qty_kg' => 'Stok tidak boleh minus. Stok saat ini 10 kg.']);

        $this->assertEquals(10, $product->fresh()->stock_kg);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_reason_is_required(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.adjust', $product), ['direction' => 'out', 'qty_kg' => 0, 'note' => ' '])
            ->assertSessionHasErrors(['qty_kg', 'note']);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_adjustment_below_minimum_opens_low_stock_alert(): void
    {
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.adjust', $product), ['direction' => 'out', 'qty_kg' => 150, 'note' => 'Barang rusak terkena air']);

        $this->assertSame(StockAlertStatus::Open, StockAlert::sole()->status);
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
    }

    public function test_product_pages_link_to_stock_page(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.products.index'))->assertSee(route('admin.products.stock', $product));
        $this->actingAs($this->admin)->get(route('admin.products.edit', $product))->assertSee(route('admin.products.stock', $product));
    }

    public function test_owner_cannot_adjust_stock(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create(['stock_kg' => 500]);

        $this->actingAs($owner)->get(route('admin.products.stock', $product))->assertForbidden();
        $this->actingAs($owner)
            ->post(route('admin.products.stock.adjust', $product), ['direction' => 'in', 'qty_kg' => 100, 'note' => 'Coba'])
            ->assertForbidden();

        $this->assertEquals(500, $product->fresh()->stock_kg);
    }
}
