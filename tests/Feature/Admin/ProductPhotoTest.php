<?php

namespace Tests\Feature\Admin;

use App\Enums\CoffeeType;
use App\Models\Product;
use App\Models\ProductPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_new_product_can_be_saved_with_a_photo(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload(['photo' => UploadedFile::fake()->image('gayo.jpg', 2000, 1500)]))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::sole();
        $photo = ProductPhoto::sole();
        $this->assertSame('foto-produk/'.$photo->id, $product->image_path);

        // Dipotong persegi dalam dua ukuran.
        $this->assertSame([1280, 1280], $this->servedSize($product->largePhotoUrl()));
        $this->assertSame([640, 640], $this->servedSize($product->thumbnailUrl()));

        $this->get(route('admin.products.index'))->assertSee($product->thumbnailUrl(), false);
        $this->get(route('catalog.show', $product))->assertSee($product->largePhotoUrl(), false);
    }

    public function test_new_photo_replaces_the_previous_upload(): void
    {
        $product = Product::factory()->create();
        $oldPhoto = ProductPhoto::factory()->for($product)->create();
        $otherPhoto = ProductPhoto::factory()->create();
        $product->update(['image_path' => $oldPhoto->path()]);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->payload(['photo' => UploadedFile::fake()->image('baru.png', 800, 1000)]))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($oldPhoto);
        $this->assertModelExists($otherPhoto);
        $this->assertNotSame($oldPhoto->path(), $product->refresh()->image_path);
        // Foto kecil tidak dibesarkan.
        $this->assertSame([800, 800], $this->servedSize($product->largePhotoUrl()));
    }

    public function test_saving_without_a_photo_keeps_the_current_one(): void
    {
        $product = Product::factory()->create(['image_path' => 'images/produk/gayo.png']);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame('images/produk/gayo.png', $product->refresh()->image_path);
        $this->assertSame(asset('images/produk/kecil/gayo.webp'), $product->thumbnailUrl());
    }

    #[DataProvider('invalidPhotos')]
    public function test_invalid_photo_is_rejected_and_nothing_is_saved(\Closure $photo, string $message): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload(['photo' => $photo()]))
            ->assertSessionHasErrors(['photo' => $message]);

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_photos', 0);
    }

    /**
     * @return array<string, array{\Closure(): UploadedFile, string}>
     */
    public static function invalidPhotos(): array
    {
        return [
            'bukan gambar' => [fn () => UploadedFile::fake()->create('daftar-kopi.pdf', 20, 'application/pdf'), 'Foto harus berupa JPG, PNG, atau WebP.'],
            'terlalu kecil' => [fn () => UploadedFile::fake()->image('kecil.jpg', 300, 300), 'Lebar dan tinggi foto harus antara 600 dan 4.096 piksel.'],
            'terlalu berat' => [fn () => UploadedFile::fake()->image('berat.jpg', 800, 800)->size(5000), 'Ukuran foto paling besar 4 MB.'],
        ];
    }

    public function test_photo_is_public_cacheable_and_sets_no_cookie(): void
    {
        $photo = ProductPhoto::factory()->create();

        $response = $this->get(route('products.photo', ['photo' => $photo->id, 'size' => 'kecil']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertContent('foto kecil');

        $this->assertStringContainsString('immutable', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertSame([], $response->headers->getCookies());

        $this->get('/foto-produk/'.fake()->uuid().'/kecil')->assertNotFound();
        $this->get("/foto-produk/{$photo->id}/asli")->assertNotFound();
    }

    public function test_owner_cannot_upload_a_photo(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.products.update', $product), $this->payload(['photo' => UploadedFile::fake()->image('a.jpg', 800, 800)]))
            ->assertForbidden();

        $this->assertDatabaseCount('product_photos', 0);
    }

    /**
     * @return array{int, int}
     */
    private function servedSize(string $url): array
    {
        [$width, $height] = getimagesizefromstring($this->get($url)->assertOk()->getContent());

        return [$width, $height];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Arabika Gayo Full Wash',
            'type' => CoffeeType::Arabika->value,
            'origin' => 'Aceh Tengah, Aceh',
            'price_per_kg' => 165000,
            'min_order_kg' => 50,
            'min_stock_kg' => 200,
            'is_active' => '1',
            ...$overrides,
        ];
    }
}
