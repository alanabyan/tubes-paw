<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->decimal('stock_kg', 12, 2);
            $table->decimal('min_stock_kg', 12, 2);
            $table->string('status')->default('open');
            $table->foreignId('restock_request_id')->nullable()->constrained();
            $table->timestamps();
        });

        /*
         * PRD Aturan 7: satu produk hanya boleh punya satu alert aktif.
         * Partial unique index didukung PostgreSQL dan SQLite.
         */
        DB::statement("create unique index stock_alerts_one_open_per_product on stock_alerts (product_id) where status = 'open'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
