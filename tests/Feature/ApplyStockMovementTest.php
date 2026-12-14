<?php

namespace Tests\Feature;

use App\Actions\ApplyStockMovement;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplyStockMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_incoming_movement_increases_stock_and_is_recorded(): void
    {
        $product = Product::factory()->create(['stock_kg' => 100]);
        $admin = User::factory()->create();

        app(ApplyStockMovement::class)->handle($product, 250.5, StockMovementType::Restock, $admin, 'Restok supplier');

        $this->assertEquals(350.5, $product->fresh()->stock_kg);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'restock',
            'qty_kg' => 250.5,
            'note' => 'Restok supplier',
        ]);
    }

    public function test_outgoing_movement_decreases_stock(): void
    {
        $product = Product::factory()->create(['stock_kg' => 100]);

        app(ApplyStockMovement::class)->handle($product, -100, StockMovementType::Sale);

        $this->assertEquals(0, $product->fresh()->stock_kg);
    }

    public function test_stock_never_goes_negative(): void
    {
        $product = Product::factory()->create(['stock_kg' => 100]);

        try {
            app(ApplyStockMovement::class)->handle($product, -101, StockMovementType::Sale);
            $this->fail('Stok minus seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertEquals(100, $product->fresh()->stock_kg);
            $this->assertDatabaseCount('stock_movements', 0);
        }
    }
}
