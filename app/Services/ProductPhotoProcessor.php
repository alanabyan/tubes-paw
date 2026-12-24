<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Menyiapkan foto unggahan: dipotong persegi dari tengah dan disimpan dalam dua ukuran
 * (sama dengan foto produk bawaan: 1280px untuk halaman detail, 640px untuk kartu).
 */
class ProductPhotoProcessor
{
    private const LARGE_SIZE = 1280;

    private const SMALL_SIZE = 640;

    private const QUALITY = 82;

    /**
     * @return array{mime_type: string, large: string, small: string} Isi file, bukan path.
     *
     * @throws RuntimeException Bila file tidak bisa dibaca sebagai gambar.
     */
    public function process(UploadedFile $file): array
    {
        $image = @imagecreatefromstring($file->getContent());

        if ($image === false) {
            throw new RuntimeException('Foto tidak bisa dibaca.');
        }

        $image = $this->uprighted($image, $file);

        return [
            'mime_type' => function_exists('imagewebp') ? 'image/webp' : 'image/jpeg',
            'large' => $this->encode($this->square($image, self::LARGE_SIZE)),
            'small' => $this->encode($this->square($image, self::SMALL_SIZE)),
        ];
    }

    /**
     * Foto dari HP sering disimpan miring dengan catatan arah di EXIF.
     */
    private function uprighted(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $degrees = match (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return $degrees === 0 ? $image : imagerotate($image, $degrees, 0);
    }

    /**
     * Potong persegi dari tengah; foto yang lebih kecil dari $maxSize tidak dibesarkan.
     */
    private function square(GdImage $image, int $maxSize): GdImage
    {
        $side = min(imagesx($image), imagesy($image));
        $size = min($side, $maxSize);

        $square = imagecreatetruecolor($size, $size);
        // Latar putih untuk PNG transparan, supaya tidak menjadi hitam.
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled(
            $square, $image, 0, 0,
            intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2),
            $size, $size, $side, $side,
        );

        return $square;
    }

    private function encode(GdImage $image): string
    {
        ob_start();
        function_exists('imagewebp') ? imagewebp($image, null, self::QUALITY) : imagejpeg($image, null, self::QUALITY);

        return (string) ob_get_clean();
    }
}
