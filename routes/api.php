<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ControllerAdmin;
use App\Http\Controllers\LogoController;
use App\Http\Controllers\SliderController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;

// login
Route::prefix('admin')->group(function () {
    Route::post('/register', [ControllerAdmin::class, 'register']);
    Route::post('/login', [ControllerAdmin::class, 'login']);
    Route::middleware('auth:sanctum')->post('/logout', [ControllerAdmin::class, 'logout']);
    Route::middleware('auth:sanctum')->get('/me', [ControllerAdmin::class, 'me']);
      Route::post('/profile', [ControllerAdmin::class, 'updateProfile']);
});
// logo
Route::apiResource('logos', LogoController::class);
// slider
Route::prefix('sliders')->group(function () {
    Route::get('/', [SliderController::class, 'index'])->name('sliders.index');
    Route::post('/', [SliderController::class, 'store'])->name('sliders.store');
    Route::get('/{slider}', [SliderController::class, 'show'])->name('sliders.show');
    Route::put('/{slider}', [SliderController::class, 'update'])->name('sliders.update');
    Route::delete('/{slider}', [SliderController::class, 'destroy'])->name('sliders.destroy');
});
// banner
Route::prefix('banners')->group(function () {
    Route::get('/', [BannerController::class, 'index']);  
    Route::post('/', [BannerController::class, 'store']);  
    Route::get('/{banner}', [BannerController::class, 'show']);  
    Route::put('/{banner}', [BannerController::class, 'update']);  
    Route::delete('/{banner}', [BannerController::class, 'destroy']);  
});
// product
Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('products.index');
    Route::post('/', [ProductController::class, 'store'])->name('products.store');
    Route::get('/{id}', [ProductController::class, 'show'])->name('products.show');
    Route::put('/{id}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
});
// order
Route::get('/orders/{id}', [OrderController::class, 'show']);
Route::get('/sanctum/csrf-cookie', [\Laravel\Sanctum\Http\Controllers\CsrfCookieController::class, 'show']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/orders', [CheckoutController::class, 'getOrders']);
Route::delete('/orders/{id}', [CheckoutController::class, 'deleteOrder']);
Route::post('/checkout', [CheckoutController::class, 'checkout']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);

    // API routes for order management
Route::prefix('orders')->group(function () {
    Route::patch('/{id}', [CheckoutController::class, 'updateOrderStatus'])->name('orders.update');
});

Route::post('/checkout', [CheckoutController::class, 'checkout'])->name('checkout');