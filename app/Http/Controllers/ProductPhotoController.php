<?php

namespace App\Http\Controllers;

use App\Models\ProductPhoto;
use Illuminate\Http\Response;

class ProductPhotoController extends Controller
{
    /**
     * Tampilkan foto unggahan. Isi satu alamat tidak pernah berubah, jadi disimpan setahun
     * oleh browser dan CDN; database hanya dibaca saat pertama kali.
     */
    public function __invoke(string $photo, string $size): Response
    {
        $column = $size === ProductPhoto::SIZE_LARGE ? 'large_base64' : 'small_base64';
        $photo = ProductPhoto::query()->select(['id', 'mime_type', $column])->findOrFail($photo);

        return response(base64_decode($photo->getAttribute($column)), 200, [
            'Content-Type' => $photo->mime_type,
            'Cache-Control' => 'public, max-age=31536000, s-maxage=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
