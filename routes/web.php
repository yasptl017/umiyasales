<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DailyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\ShopController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', [ShopController::class, 'index'])->name('shop');

Route::get('/product/{product}', [ShopController::class, 'show'])->name('product.show');

Route::get('/go/whatsapp', function () {
    $url = Setting::get('whatsapp_group');

    return $url ? redirect()->away($url) : redirect()->route('shop');
})->name('go.whatsapp');

// Fallback for hosts where `php artisan storage:link` (public/storage symlink) isn't available.
// When the symlink exists the web server serves files directly and this route is never hit.
Route::get('/storage/{path}', function (string $path) {
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path);
})->where('path', '.*');

Route::view('/contact', 'shop.contact')->name('contact');
Route::view('/social', 'shop.social')->name('social');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,1']);

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('password', [AuthController::class, 'password'])->name('password');

    Route::get('products/search', [ProductController::class, 'search'])->name('products.search');
    Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
    Route::resource('products', ProductController::class)->except('show');
    Route::patch('products/{product}/status', [ProductController::class, 'status'])->name('products.status');
    Route::patch('products/{product}/today', [ProductController::class, 'today'])->name('products.today');

    Route::get('stock', [StockController::class, 'index'])->name('stock');
    Route::post('stock', [StockController::class, 'update'])->name('stock.update');

    Route::get('daily', [DailyController::class, 'create'])->name('daily');
    Route::post('daily', [DailyController::class, 'store'])->name('daily.store');
    Route::get('daily/register', [DailyController::class, 'register'])->name('daily.register');
    Route::delete('daily/{daily}', [DailyController::class, 'destroy'])->name('daily.destroy');

    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('settings', [SettingController::class, 'edit'])->name('settings');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
});
