<?php

namespace App\Providers;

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
    }
}
