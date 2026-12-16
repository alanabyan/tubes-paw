<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // URL resource berbahasa Indonesia: /produk/tambah, /produk/{id}/ubah.
        Route::resourceVerbs([
            'create' => 'tambah',
            'edit' => 'ubah',
        ]);

        // PRD bagian keamanan: batasi laju checkout per IP.
        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));

        // PRD bagian keamanan: batasi percobaan menebak kode pesanan + no. HP/email.
        RateLimiter::for('order-lookup', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        // Setiap hitung ongkir memanggil API Lalamove; batasi supaya tidak disalahgunakan.
        RateLimiter::for('delivery-quote', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));

        // Mengisi alamat dari titik peta memanggil Nominatim, yang meminta pemakaian hemat.
        RateLimiter::for('reverse-geocode', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));

        // Halaman pesanan mengecek status bayar tiap 5 detik; beri ruang untuk beberapa tab.
        RateLimiter::for('order-status', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));
    }
}
