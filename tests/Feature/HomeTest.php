<?php

namespace Tests\Feature;

use App\Enums\CoffeeType;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_home_with_featured_products(): void
    {
        Product::factory()->create(['name' => 'Arabika Gayo', 'price_per_kg' => 165000, 'image_path' => 'images/produk/gayo.png']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Biji kopi pilihan, siap kamu seduh.')
            ->assertSee('Arabika Gayo')
            ->assertSee('165.000')
            ->assertSee(asset('images/produk/kecil/gayo.webp'))
            ->assertSee(route('catalog.index'))
            ->assertSee(route('orders.track.store'));
    }

    public function test_nav_links_back_to_home_from_other_pages(): void
    {
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('href="'.route('home').'"', false)
            ->assertSeeText('Beranda');

        $this->get(route('home'))->assertSee('aria-current="page"', false);
    }

    public function test_home_shows_at_most_four_products(): void
    {
        Product::factory()->count(6)->sequence(fn ($sequence) => ['name' => 'Produk '.$sequence->index])->create();

        $response = $this->get(route('home'))->assertOk();

        $this->assertCount(4, $response->viewData('products'));
    }

    public function test_home_hides_inactive_products(): void
    {
        Product::factory()->inactive()->create(['name' => 'Produk Disembunyikan']);

        $this->get(route('home'))->assertDontSee('Produk Disembunyikan');
    }

    public function test_home_filters_by_coffee_type(): void
    {
        Product::factory()->create(['name' => 'Robusta Dampit', 'type' => CoffeeType::Robusta]);
        Product::factory()->create(['name' => 'Arabika Toraja', 'type' => CoffeeType::Arabika]);

        $this->get(route('home', ['jenis' => 'robusta']))
            ->assertSee('Robusta Dampit')
            ->assertDontSee('Arabika Toraja');
    }

    public function test_add_button_puts_the_minimum_order_in_the_cart(): void
    {
        $product = Product::factory()->create(['min_order_kg' => 50, 'stock_kg' => 500]);

        $this->get(route('home'))
            ->assertSee('name="qty_kg" value="50"', false)
            ->assertSee('name="product_id" value="'.$product->id.'"', false);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty_kg' => 50])
            ->assertRedirect(route('cart.index'));

        $this->assertSame(50, app(Cart::class)->quantityOf($product->id));
    }

    public function test_sold_out_product_has_no_add_button(): void
    {
        Product::factory()->create(['name' => 'Kopi Habis', 'stock_kg' => 0]);

        $this->get(route('home'))
            ->assertSee('Stok habis')
            ->assertDontSee('name="qty_kg"', false);
    }

    public function test_cards_use_the_small_photo_and_fall_back_to_the_original(): void
    {
        $withThumbnail = Product::factory()->create(['image_path' => 'images/produk/toraja.png']);
        $withoutThumbnail = Product::factory()->create(['image_path' => 'images/produk/belum-ada-versi-kecil.png']);

        $this->assertSame(asset('images/produk/kecil/toraja.webp'), $withThumbnail->thumbnailUrl());
        $this->assertSame(asset('images/produk/belum-ada-versi-kecil.png'), $withoutThumbnail->thumbnailUrl());
        $this->assertNull(Product::factory()->make(['image_path' => null])->thumbnailUrl());
    }

    public function test_product_without_photo_uses_the_fallback_icon(): void
    {
        Product::factory()->create(['image_path' => null]);

        $this->get(route('home'))->assertSee(asset('images/brand/icon-coffee.svg'));
    }
}
