<?php

use App\Http\Controllers\Seller\SellerController;
use App\Http\Controllers\Shop\ChatController;
use App\Http\Middleware\EnsureSeller;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureSeller::class])->prefix('seller')->controller(SellerController::class)->group(function () {
    Route::get('/', 'dashboard');

    Route::get('/products', 'products');
    Route::get('/products/create', 'createProduct');
    Route::post('/products', 'storeProduct');
    Route::get('/products/{product}/edit', 'editProduct');
    Route::post('/products/{product}', 'updateProduct');
    Route::delete('/products/{product}', 'deleteProduct');

    Route::get('/orders', 'orders');
    Route::get('/orders/{order}', 'order');
    Route::post('/orders/{order}/status', 'updateOrder');
    Route::post('/orders/{order}/return', 'returnOrder');

    Route::get('/wallet', 'wallet');
    Route::post('/wallet/withdraw', 'withdraw')->middleware('throttle:forms');

    Route::get('/coupons', 'coupons');
    Route::post('/coupons', 'storeCoupon');
    Route::post('/coupons/{coupon}', 'updateCoupon');
    Route::delete('/coupons/{coupon}', 'deleteCoupon');

    Route::get('/feedback', 'feedback');
    Route::post('/reviews/{review}/reply', 'replyReview');
    Route::post('/questions/{question}/answer', 'answer');

    Route::get('/messages/{user?}', [ChatController::class, 'seller']);
    Route::post('/messages/{user}', [ChatController::class, 'sellerSend'])->middleware('throttle:chat');

    Route::get('/settings', 'settings');
    Route::post('/settings', 'saveSettings');
});
