<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LalamoveWebhookController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\ProductPhotoController;
use App\Http\Controllers\TrackOrderController;
use App\Models\ProductPhoto;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/biji-kopi', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{product}', [CatalogController::class, 'show'])->whereNumber('product')->name('catalog.show');

// Tanpa middleware web: tidak ada cookie sesi, jadi fotonya bisa disimpan CDN.
Route::get('/foto-produk/{photo}/{size}', ProductPhotoController::class)
    ->whereUuid('photo')
    ->whereIn('size', [ProductPhoto::SIZE_SMALL, ProductPhoto::SIZE_LARGE])
    ->withoutMiddleware('web')
    ->name('products.photo');

Route::controller(CartController::class)->prefix('keranjang')->name('cart.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::patch('/{product}', 'update')->whereNumber('product')->name('update');
    Route::delete('/{product}', 'destroy')->whereNumber('product')->name('destroy');
});

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
Route::post('/checkout/ongkir', [CheckoutController::class, 'quote'])->middleware('throttle:delivery-quote')->name('checkout.quote');
Route::post('/checkout/alamat', [CheckoutController::class, 'address'])->middleware('throttle:reverse-geocode')->name('checkout.address');

Route::get('/cek-pesanan', [TrackOrderController::class, 'create'])->name('orders.track');
Route::post('/cek-pesanan', [TrackOrderController::class, 'store'])->middleware('throttle:order-lookup')->name('orders.track.store');
Route::get('/pesanan/{code}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/pesanan/{code}/lacak', [OrderController::class, 'tracking'])->name('orders.tracking');
Route::get('/pesanan/{code}/bukti-bayar', [OrderController::class, 'receipt'])->name('orders.receipt');
Route::get('/pesanan/{code}/status', [OrderController::class, 'status'])->middleware('throttle:order-status')->name('orders.status');
Route::post('/pesanan/{code}/bayar', [OrderController::class, 'pay'])->middleware('throttle:checkout')->name('orders.pay');
Route::post('/pesanan/{code}/ganti-bank', [OrderController::class, 'changeBank'])->middleware('throttle:checkout')->name('orders.change-bank');

// Webhook, dikecualikan dari CSRF di bootstrap/app.php. Midtrans: status dicek ulang ke API-nya; Lalamove: signature diverifikasi.
Route::post('/midtrans/notification', MidtransNotificationController::class)->name('midtrans.notification');
Route::post('/lalamove/webhook', LalamoveWebhookController::class)->name('lalamove.webhook');

// Dipanggil Vercel Cron (lihat vercel.json), dilindungi CRON_SECRET.
Route::get('/cron/expire-orders', [CronController::class, 'expireOrders'])->name('cron.expire-orders');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}', [NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
        Route::get('/dashboard/penjualan.csv', Admin\SalesExportController::class)->name('sales.export');

        Route::resource('produk', Admin\ProductController::class)
            ->except(['show', 'destroy'])
            ->parameters(['produk' => 'product'])
            ->names('products');
        Route::patch('/produk/{product}/status', [Admin\ProductController::class, 'toggleActive'])->name('products.toggle-active');
        Route::get('/produk/{product}/stok', [Admin\StockController::class, 'show'])->whereNumber('product')->name('products.stock');
        Route::post('/produk/{product}/stok', [Admin\StockController::class, 'adjust'])->whereNumber('product')->name('products.stock.adjust');

        Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{order:code}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('/pesanan/{order:code}/bukti-bayar', [Admin\OrderController::class, 'receipt'])->name('orders.receipt');
        Route::patch('/pesanan/{order:code}/siap-diambil', [Admin\OrderController::class, 'markReady'])->name('orders.ready');
        Route::post('/pesanan/{order:code}/siap-diambil/email', [Admin\OrderController::class, 'resendReadyEmail'])->middleware('throttle:5,1')->name('orders.ready-email');
        Route::patch('/pesanan/{order:code}/sudah-diambil', [Admin\OrderController::class, 'markPickedUp'])->name('orders.picked-up');
        Route::patch('/pesanan/{order:code}/dana-dikembalikan', [Admin\OrderController::class, 'markRefunded'])->name('orders.refunded');
        Route::post('/pesanan/{order:code}/kurir/cek-ongkir', [Admin\OrderController::class, 'quoteCourier'])->name('orders.courier.quote');
        Route::post('/pesanan/{order:code}/kurir', [Admin\OrderController::class, 'bookCourier'])->name('orders.courier.book');

        Route::get('/harga', [Admin\PriceController::class, 'index'])->name('prices.index');
        Route::patch('/harga/{product}', [Admin\PriceController::class, 'update'])->whereNumber('product')->name('prices.update');

        Route::resource('supplier', Admin\SupplierController::class)
            ->except(['show'])
            ->names('suppliers');

        Route::resource('restok', Admin\RestockController::class)
            ->only(['index', 'create', 'store'])
            ->parameters(['restok' => 'restock'])
            ->names('restocks');
        Route::patch('/restok/{restock}/terima', [Admin\RestockController::class, 'receive'])->name('restocks.receive');
    });

    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('/dashboard', Owner\DashboardController::class)->name('dashboard');
        Route::get('/dashboard/penjualan.csv', Owner\SalesExportController::class)->name('sales.export');

        Route::get('/restok', [Owner\RestockController::class, 'index'])->name('restocks.index');
        Route::patch('/restok/{restock}/setujui', [Owner\RestockController::class, 'approve'])->name('restocks.approve');
        Route::patch('/restok/{restock}/tolak', [Owner\RestockController::class, 'reject'])->name('restocks.reject');
    });
});
