<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto kemasan dari desain Figma, dicocokkan lewat nama produk yang sudah ada.
     *
     * @var array<string, string>
     */
    private const DESIGN_PHOTOS = [
        'Gayo' => 'images/produk/gayo.png',
        'Toraja' => 'images/produk/toraja.png',
        'Temanggung' => 'images/produk/temanggung.png',
        'Kintamani' => 'images/produk/kintamani.png',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('origin');
        });

        foreach (self::DESIGN_PHOTOS as $keyword => $path) {
            DB::table('products')
                ->whereNull('image_path')
                ->where('name', 'like', '%'.$keyword.'%')
                ->update(['image_path' => $path]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
