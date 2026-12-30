<?php

use App\Http\Controllers\Seller\BooksController;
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

    // The shop's own books
    Route::controller(BooksController::class)->group(function () {
        Route::get('/items', 'items');
        Route::get('/people', 'people');

        Route::prefix('{kind}')->whereIn('kind', ['sales', 'purchases'])->group(function () {
            Route::get('/', 'bills');
            Route::get('/new', 'newBill');
            Route::post('/', 'saveBill');
            Route::get('/{id}', 'bill')->whereNumber('id');
            Route::get('/{id}/print', 'printBill')->whereNumber('id');
            Route::post('/{id}/return', 'returnBill')->whereNumber('id');
            Route::post('/{id}/cancel', 'cancelBill')->whereNumber('id');
        });

        Route::prefix('{people}')->whereIn('people', ['customers', 'suppliers'])->group(function () {
            Route::get('/', 'parties');
            Route::post('/', 'saveParty');
            Route::get('/{id}', 'party')->whereNumber('id');
            Route::post('/{id}', 'saveParty')->whereNumber('id');
            Route::delete('/{id}', 'deleteParty')->whereNumber('id');
            Route::post('/{id}/pay', 'pay')->whereNumber('id');
        });

        Route::get('/cash', 'cash');
        Route::post('/cash', 'saveCash');
        Route::delete('/cash/{id}', 'deleteCash')->whereNumber('id');
        Route::get('/accounts', 'accounts');
    });
});
