<?php

use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LinkBatchController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// Public
Route::get('/masuk', [AuthController::class, 'show'])->name('login');
Route::post('/tamu', [AuthController::class, 'startGuest'])->middleware('throttle:guest')->name('guest.start');
Route::post('/perangkat/pulihkan', [AuthController::class, 'restore'])->middleware('throttle:restore')->name('device.restore');
Route::get('/syarat', [PageController::class, 'terms'])->name('terms');
Route::get('/privasi', [PageController::class, 'privacy'])->name('privacy');
Route::post('/internal/maintenance', MaintenanceController::class)->middleware('throttle:6,1');

Route::middleware('auth')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('home');
    Route::get('/tambah', [LinkBatchController::class, 'create'])->name('links.create');
    Route::post('/tambah', [LinkBatchController::class, 'store'])->middleware('throttle:30,1')->name('links.store');
    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/sampah', [ProductController::class, 'trash'])->name('trash');
    Route::post('/sampah/{product}/pulihkan', [ProductController::class, 'restore'])->withTrashed()->name('trash.restore');
    Route::delete('/sampah/{product}', [ProductController::class, 'forceDestroy'])->withTrashed()->name('trash.destroy');

    Route::get('/pengaturan', [PageController::class, 'settings'])->name('settings');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('api')->group(function () {
        Route::get('/products', [ProductApiController::class, 'index']);
        Route::post('/links/preview', [LinkBatchController::class, 'preview'])->middleware('throttle:60,1');
        Route::post('/products/copied', [ProductApiController::class, 'copiedMany']);
        Route::post('/products/{product}/copied', [ProductApiController::class, 'copied']);
        Route::post('/products/{product}/favorite', [ProductApiController::class, 'favorite']);
    });
});
