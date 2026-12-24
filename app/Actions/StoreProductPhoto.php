<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\ProductPhoto;
use App\Services\ProductPhotoProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Simpan foto unggahan sebagai foto produk, menggantikan unggahan sebelumnya.
 */
class StoreProductPhoto
{
    public function __construct(private ProductPhotoProcessor $processor) {}

    /**
     * @throws ValidationException Bila file tidak bisa dibaca sebagai gambar.
     */
    public function handle(Product $product, UploadedFile $file): ProductPhoto
    {
        try {
            $images = $this->processor->process($file);
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak bisa dibaca. Coba file lain.']);
        }

        return DB::transaction(function () use ($product, $images): ProductPhoto {
            $photo = ProductPhoto::create([
                'product_id' => $product->id,
                'mime_type' => $images['mime_type'],
                'large_base64' => base64_encode($images['large']),
                'small_base64' => base64_encode($images['small']),
            ]);

            $product->update(['image_path' => $photo->path()]);

            ProductPhoto::query()->where('product_id', $product->id)->whereKeyNot($photo->id)->delete();

            return $photo;
        });
    }
}
