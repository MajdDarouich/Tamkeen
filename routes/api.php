<?php

use App\Http\Controllers\api\CustomerAuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('customer')->group(function () {
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('register', [CustomerAuthController::class, 'register']);
        Route::post('login', [CustomerAuthController::class, 'login']);
    });

    Route::middleware('auth:customer')->group(function () {
        Route::get('me', fn (Request $request) => $request->user());
        Route::post('logout', [CustomerAuthController::class, 'logout']);

        Route::get('orders', [OrderController::class, 'index'])->name('api.customer.orders.index');
        Route::post('orders', [OrderController::class, 'store'])->name('api.customer.orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('api.customer.orders.show');
        Route::delete('orders/{order}', [OrderController::class, 'cancel'])->name('api.customer.orders.cancel');

        Route::get('products', [ProductController::class, 'index'])->name('api.products.index');
        Route::get('products/{product}', [ProductController::class, 'show'])->name('api.products.show');

    });
});
