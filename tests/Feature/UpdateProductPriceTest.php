<?php

namespace Tests\Feature;

use App\Actions\UpdateProductPrice;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

class UpdateProductPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_price_creates_open_history_row(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['price_per_kg' => 150_000]);

        app(UpdateProductPrice::class)->handle($product, 150_000, $admin);

        $price = $product->prices()->sole();
        $this->assertSame(150_000, $price->price_per_kg);
        $this->assertNull($price->effective_to);
        $this->assertSame($admin->id, $price->changed_by);
    }

    public function test_new_price_closes_old_history_and_updates_product(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['price_per_kg' => 150_000]);
        $action = app(UpdateProductPrice::class);

        Date::setTestNow('2026-12-01 10:00:00');
        $action->handle($product, 150_000, $admin);

        Date::setTestNow('2026-12-08 09:00:00');
        $action->handle($product, 165_000, $admin);

        $this->assertSame(165_000, $product->refresh()->price_per_kg);
        $this->assertSame(2, $product->prices()->count());
        $this->assertSame('2026-12-08 09:00:00', $product->prices()->where('price_per_kg', 150_000)->sole()->effective_to->toDateTimeString());
        $this->assertNull($product->prices()->where('price_per_kg', 165_000)->sole()->effective_to);
    }

    public function test_same_price_does_not_add_history(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 150_000]);
        $action = app(UpdateProductPrice::class);

        $action->handle($product, 150_000, null);
        $action->handle($product, 150_000, null);

        $this->assertSame(1, $product->prices()->count());
    }

    public function test_existing_order_items_keep_their_copied_price(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 150_000]);
        $item = OrderItem::factory()->for($product)->create(['price_per_kg' => 150_000, 'subtotal' => 7_500_000]);

        app(UpdateProductPrice::class)->handle($product, 200_000, null);

        $this->assertSame(150_000, $item->refresh()->price_per_kg);
    }
}
