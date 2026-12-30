<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Shop\AccountController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\ChatController;
use App\Http\Controllers\Shop\StoreController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

// Storefront
Route::controller(StoreController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/products', 'products');
    Route::get('/suggest', 'suggest')->middleware('throttle:90,1');
    Route::get('/product/{slug}', 'product');
    Route::get('/shops', 'shops');
    Route::get('/shop/{slug}', 'shop');
    Route::get('/page/{page}', 'page')->whereIn('page', ['about', 'terms', 'privacy', 'returns']);
    Route::get('/contact', 'contact');
    Route::post('/contact', 'sendContact')->middleware('throttle:forms');
    Route::get('/track', 'track')->middleware('throttle:30,1');
    Route::get('/sell', 'sell');
    Route::post('/sell', 'openShop')->middleware(['auth', 'throttle:forms']);
    Route::get('/areas', 'areas')->middleware('throttle:60,1');
    Route::get('/lang/{lang}', 'language')->whereIn('lang', SetLocale::LANGUAGES);
    Route::get('/compare', 'compare');
    Route::get('/help/{guide?}', 'help')->whereIn('guide', ['customer', 'seller']);
    Route::get('/sitemap.xml', 'sitemap');
    Route::get('/manifest.webmanifest', 'manifest');
});

// Cart and checkout
Route::controller(CartController::class)->group(function () {
    Route::get('/cart', 'index');
    Route::post('/cart', 'add');
    Route::patch('/cart/{key}', 'update');
    Route::post('/cart/coupon', 'coupon')->middleware('throttle:forms');
    Route::get('/checkout', 'checkout')->middleware('auth');
    Route::post('/checkout', 'place')->middleware(['auth', 'throttle:forms']);
});

// Login and registration, shared by customers, companies and admins
Route::controller(AuthController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', 'showLogin')->name('login');
        Route::post('/login', 'login')->middleware('throttle:20,1');
        Route::get('/register', 'showRegister')->name('register');
        Route::post('/register', 'register')->middleware('throttle:forms');
        Route::get('/forgot-password', 'showForgot');
        Route::post('/forgot-password', 'sendReset')->middleware('throttle:5,10');
        Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
        Route::post('/reset-password', 'reset')->middleware('throttle:forms');
    });
    Route::post('/logout', 'logout')->middleware('auth')->name('logout');
});
Route::redirect('/admin/login', '/login');

// Customer account
Route::middleware('auth')->controller(AccountController::class)->group(function () {
    Route::prefix('account')->group(function () {
        Route::redirect('/', '/account/orders');
        Route::get('/orders', 'orders');
        Route::get('/orders/{order}', 'order');
        Route::post('/orders/{order}/cancel', 'cancel');
        Route::post('/orders/{order}/return', 'requestReturn');
        Route::post('/items/{item}/review', 'review');
        Route::get('/wishlist', 'wishlist');
        Route::get('/following', 'following');
        Route::get('/messages/{shop?}', [ChatController::class, 'customer']);
        Route::post('/messages/{shop}', [ChatController::class, 'customerSend'])->middleware('throttle:chat');
        Route::get('/notifications', 'notifications');
        Route::get('/profile', 'profile');
        Route::post('/profile', 'updateProfile')->middleware('throttle:forms');
        Route::post('/address', 'saveAddress')->middleware('throttle:forms');
        Route::delete('/addresses/{id}', 'deleteAddress');
    });
    Route::post('/wishlist/{product}', 'toggleWish');
    Route::post('/shops/{vendor}/follow', 'follow');
    Route::post('/products/{product}/alert', 'stockAlert');
    Route::post('/questions/{product}', 'ask')->middleware('throttle:forms');
    Route::get('/invoice/{order}', 'invoice');
});

require __DIR__.'/seller.php';
require __DIR__.'/admin.php';
