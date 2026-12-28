<?php

use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\MarketController;
use App\Http\Controllers\Admin\SystemController;
use Illuminate\Support\Facades\Route;

// Every page needs "access admin" plus the permission for what it does
Route::middleware(['auth', 'can:access admin'])->prefix('admin')->group(function () {
    Route::controller(MarketController::class)->group(function () {
        Route::get('/', 'dashboard');
        Route::redirect('/dashboard', '/admin');

        Route::get('/vendors', 'vendors')->middleware('can:view vendors');
        Route::post('/vendors/{vendor}/status', 'vendorStatus')->middleware('can:approve vendors');
        Route::post('/vendors/{vendor}/commission', 'vendorCommission')->middleware('can:manage commission');
        Route::post('/vendors/{vendor}/flags', 'vendorFlags')->middleware('can:edit vendors');
        Route::post('/vendors/{vendor}/adjust', 'vendorAdjust')->middleware('can:manage withdrawals');
        Route::delete('/vendors/{vendor}', 'deleteVendor')->middleware('can:delete vendors');

        Route::get('/products', 'products')->middleware('can:view products');
        Route::get('/products/create', 'createProduct')->middleware('can:create products');
        Route::post('/products', 'storeProduct')->middleware('can:create products');
        Route::get('/products/{product}/edit', 'editProduct')->middleware('can:edit products');
        Route::post('/products/{product}', 'updateProduct')->middleware('can:edit products');
        Route::post('/products/{product}/flags', 'productFlags')->middleware('can:edit products');
        Route::delete('/products/{product}', 'deleteProduct')->middleware('can:delete products');

        Route::get('/orders', 'orders')->middleware('can:view orders');
        Route::get('/orders/{order}', 'order')->middleware('can:view orders');
        Route::post('/orders/{order}/status', 'updateOrder')->middleware('can:edit orders');
        Route::post('/orders/{order}/return', 'returnOrder')->middleware('can:edit orders');
        Route::post('/orders/{order}/refunded', 'refunded')->middleware('can:manage payments');

        Route::get('/payments', 'payments')->middleware('can:manage payments');
        Route::post('/payments/{checkout}', 'verifyPayment')->middleware('can:manage payments');
        Route::get('/withdrawals', 'withdrawals')->middleware('can:manage withdrawals');
        Route::post('/withdrawals/{withdrawal}', 'processWithdrawal')->middleware('can:manage withdrawals');
        Route::get('/report', 'report')->middleware('can:view reports');

        Route::middleware('can:manage coupons')->group(function () {
            Route::get('/coupons', 'coupons');
            Route::post('/coupons', 'storeCoupon');
            Route::post('/coupons/{coupon}', 'updateCoupon');
            Route::delete('/coupons/{coupon}', 'deleteCoupon');
        });
    });

    Route::controller(AreaController::class)->middleware('can:manage areas')->group(function () {
        Route::get('/areas', 'index');
        Route::post('/areas', 'save');
        Route::post('/areas/{area}', 'save');
        Route::delete('/areas/{area}', 'delete');
    });

    Route::controller(SystemController::class)->group(function () {
        Route::get('/help', 'help');

        foreach ([['categories', 'category', 'Category'], ['brands', 'brand', 'Brand']] as [$plural, $single, $name]) {
            Route::get("/$plural", $plural)->middleware("can:view $plural");
            Route::post("/$plural", "save$name")->middleware("can:create $plural");
            Route::post("/$plural/{{$single}}", "save$name")->middleware("can:edit $plural");
            Route::delete("/$plural/{{$single}}", "delete$name")->middleware("can:delete $plural");
        }

        Route::middleware('can:manage content')->group(function () {
            Route::get('/banners', 'banners');
            Route::post('/banners', 'saveBanner');
            Route::post('/banners/{banner}', 'saveBanner');
            Route::delete('/banners/{banner}', 'deleteBanner');
            Route::get('/messages', 'messages');
            Route::post('/messages/{message}', 'readMessage');
            Route::delete('/messages/{message}', 'deleteMessage');
            Route::get('/reviews', 'reviews');
            Route::post('/reviews/{review}', 'toggleReview');
        });

        Route::get('/users', 'users')->middleware('can:view users');
        Route::post('/users', 'saveUser')->middleware('can:create users');
        Route::post('/users/{user}', 'saveUser')->middleware('can:edit users');
        Route::delete('/users/{user}', 'deleteUser')->middleware('can:delete users');

        Route::get('/roles', 'roles')->middleware('can:view roles');
        Route::post('/roles', 'saveRole')->middleware('can:create roles');
        Route::post('/roles/{role}', 'saveRole')->middleware('can:edit roles');
        Route::delete('/roles/{role}', 'deleteRole')->middleware('can:delete roles');
        Route::post('/permissions', 'savePermission')->middleware('can:create permissions');
        Route::post('/permissions/{permission}', 'savePermission')->middleware('can:edit permissions');
        Route::delete('/permissions/{permission}', 'deletePermission')->middleware('can:delete permissions');

        Route::get('/settings', 'settings')->middleware('can:manage settings');
        Route::post('/settings', 'saveSettings')->middleware('can:manage settings');
    });
});
