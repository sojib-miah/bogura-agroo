<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\Auth\RegisterController as FrontRegisterController;
use App\Http\Controllers\Frontend\Auth\LoginController as FrontLoginController;


// include route
require __DIR__ . '/admin.php';

Route::get('/', [HomeController::class, 'index'])->name('home');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [FrontLoginController::class, 'show'])->name('login');
    Route::post('/login', [FrontLoginController::class, 'login']);
    Route::get('/register', [FrontRegisterController::class, 'show'])->name('register');
    Route::post('/register', [FrontRegisterController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [FrontLoginController::class, 'logout'])->name('logout');
});


// storage link 
Route::get('/storage-link', function () {
    Artisan::call('storage:link');
    return 'Storage link created';
});
