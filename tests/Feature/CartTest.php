<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_cart_shows_empty_state(): void
    {
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Keranjang masih kosong.');
    }

    public function test_guest_can_add_product_to_cart(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 60])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', [$product->id => 60]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('6.000.000')
            ->assertSee('data-cart-count', false);
    }

    public function test_adding_same_product_twice_sums_quantity(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 60]])
            ->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 40])
            ->assertSessionHas('cart', [$product->id => 100]);
    }

    public function test_cart_holds_multiple_products(): void
    {
        $arabika = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);
        $robusta = Product::factory()->create(['price_per_kg' => 50000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$arabika->id => 50, $robusta->id => 100]])
            ->get(route('cart.index'))
            ->assertSee($arabika->name)
            ->assertSee($robusta->name)
            ->assertSee('10.000.000');
    }

    public function test_quantity_below_minimum_order_is_rejected(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 49])
            ->assertSessionHasErrors('qty_kg')
            ->assertSessionMissing('cart');
    }

    public function test_quantity_above_available_stock_is_rejected(): void
    {
        $product = Product::factory()->create(['stock_kg' => 200, 'min_order_kg' => 50]);
        OrderItem::factory()
            ->for(Order::factory()->state(['status' => OrderStatus::PendingPayment, 'expires_at' => now()->addHours(5)]))
            ->for($product)
            ->create(['qty_kg' => 100]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 150])
            ->assertSessionHasErrors(['qty_kg' => "Stok {$product->name} yang tersedia tinggal 100 kg."]);
    }

    public function test_existing_cart_quantity_counts_against_stock(): void
    {
        $product = Product::factory()->create(['stock_kg' => 100, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 80]])
            ->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 50])
            ->assertSessionHasErrors('qty_kg')
            ->assertSessionHas('cart', [$product->id => 80]);
    }

    public function test_quantity_must_be_whole_kilograms(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 50.5])
            ->assertSessionHasErrors('qty_kg');
    }

    public function test_inactive_product_cannot_be_added(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 100])
            ->assertSessionHasErrors(['product_id' => 'Produk tidak tersedia.'])
            ->assertSessionMissing('cart');
    }

    public function test_guest_can_update_quantity(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 60]])
            ->patch(route('cart.update', $product), ['qty_kg' => 120])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', [$product->id => 120]);
    }

    public function test_invalid_update_errors_only_on_that_row(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 60]])
            ->patch(route('cart.update', $product), ['qty_kg' => 10])
            ->assertSessionHasErrorsIn(UpdateCartItemRequest::errorBagFor($product->id), 'qty_kg')
            ->assertSessionHas('cart', [$product->id => 60]);
    }

    public function test_rejected_update_tells_the_quantity_kept_in_cart(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 60]])
            ->from(route('cart.index'))
            ->followingRedirects()
            ->patch(route('cart.update', $product), ['qty_kg' => 30])
            ->assertOk()
            ->assertSee('Minimal order '.$product->name.' adalah 50 kg.')
            ->assertSeeText('Jumlah di keranjang tetap 60 kg.');
    }

    public function test_cart_quantity_field_enforces_minimum_and_stock_in_the_browser(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 60]])
            ->get(route('cart.index'))
            ->assertSee('min="50"', false)
            ->assertSee('max="500"', false)
            ->assertSee('data-qty-guard', false)
            ->assertDontSee('min="1"', false);
    }

    public function test_cart_page_saves_quantity_without_reload(): void
    {
        $arabika = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);
        $robusta = Product::factory()->create(['price_per_kg' => 50000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$arabika->id => 60, $robusta->id => 50]])
            ->patchJson(route('cart.update', $arabika), ['qty_kg' => 80])
            ->assertOk()
            ->assertExactJson([
                'qty_kg' => 80,
                'subtotal' => "Rp\u{a0}8.000.000",
                'total' => "Rp\u{a0}10.500.000",
                'has_problem' => false,
            ])
            ->assertSessionHas('cart', [$arabika->id => 80, $robusta->id => 50]);
    }

    public function test_cart_page_save_below_minimum_returns_the_error(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 60]])
            ->patchJson(route('cart.update', $product), ['qty_kg' => 30])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qty_kg' => 'Minimal order '.$product->name.' adalah 50 kg.'])
            ->assertSessionHas('cart', [$product->id => 60]);
    }

    public function test_updating_product_not_in_cart_is_not_found(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->patch(route('cart.update', $product), ['qty_kg' => 60])->assertNotFound();
    }

    public function test_guest_can_remove_product(): void
    {
        $product = Product::factory()->create();

        $this->withSession(['cart' => [$product->id => 60]])
            ->delete(route('cart.destroy', $product))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', []);
    }

    public function test_deactivated_product_is_dropped_from_cart(): void
    {
        $product = Product::factory()->inactive()->create(['name' => 'Kopi Nonaktif']);

        $this->withSession(['cart' => [$product->id => 60]])
            ->get(route('cart.index'))
            ->assertDontSee('Kopi Nonaktif')
            ->assertSee('Keranjang masih kosong.')
            ->assertSessionHas('cart', []);
    }

    public function test_cart_warns_when_stock_dropped_below_cart_quantity(): void
    {
        $product = Product::factory()->create(['stock_kg' => 100, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 150]])
            ->get(route('cart.index'))
            ->assertSee("Stok {$product->name} yang tersedia tinggal 100 kg.")
            ->assertSee('Perbaiki jumlah produk yang ditandai sebelum checkout.');
    }

    public function test_cart_page_has_ten_kg_stepper_buttons_and_product_photo(): void
    {
        $product = Product::factory()->create(['min_order_kg' => 50, 'stock_kg' => 500, 'image_path' => 'images/produk/gayo.png']);

        $this->withSession(['cart' => [$product->id => 60]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('data-qty-step="-10"', false)
            ->assertSee('data-qty-step="10"', false)
            ->assertSee('data-qty-target="#qty-'.$product->id.'"', false)
            ->assertSee(asset('images/produk/kecil/gayo.webp'))
            ->assertSee('Lanjut ke checkout');
    }
}
