<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Foto kemasan Flores Bajawa dan Dampit, dibuat dengan gaya yang sama dengan foto Figma lainnya.
     *
     * @var array<string, string>
     */
    private const PHOTOS = [
        'Flores' => 'images/produk/flores-bajawa.png',
        'Dampit' => 'images/produk/dampit.png',
    ];

    /**
     * Isi foto hanya untuk produk yang belum punya foto, jadi foto yang diunggah admin tidak tertimpa.
     */
    public function up(): void
    {
        foreach (self::PHOTOS as $keyword => $path) {
            DB::table('products')
                ->whereNull('image_path')
                ->where('name', 'like', '%'.$keyword.'%')
                ->update(['image_path' => $path]);
        }
    }

    /**
     * Kosongkan lagi foto yang diisi migration ini.
     */
    public function down(): void
    {
        DB::table('products')
            ->whereIn('image_path', array_values(self::PHOTOS))
            ->update(['image_path' => null]);
    }
};
