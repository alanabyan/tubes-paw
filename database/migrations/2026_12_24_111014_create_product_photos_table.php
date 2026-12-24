<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto produk yang diunggah admin. Disimpan di database karena Vercel tidak
     * menyimpan file unggahan; isinya base64 agar aman di Postgres maupun SQLite.
     */
    public function up(): void
    {
        Schema::create('product_photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('mime_type');
            $table->longText('large_base64');
            $table->longText('small_base64');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_photos');
    }
};
