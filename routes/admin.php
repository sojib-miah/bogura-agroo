<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\BackEnd\Auth\ForgotPasswordController;
use App\Http\Controllers\BackEnd\Auth\LoginController;
use App\Http\Controllers\BackEnd\Auth\RegisterController;
use App\Http\Controllers\BackEnd\Auth\ResetPasswordController;
use App\Http\Controllers\BackEnd\DashBoard\DashBoardController;
use App\Http\Controllers\BackEnd\Permission\PermissionController;
use App\Http\Controllers\BackEnd\Profile\ProfileController;
use App\Http\Controllers\BackEnd\Role\RoleController;
use App\Http\Controllers\BackEnd\SiteSetting\SiteSettingController;
use App\Http\Controllers\BackEnd\User\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/admin', function () {
    return redirect()->route('admin.dashboard');
});

Route::prefix('admin')->group(function () {
    // Register
    Route::get('/register', [RegisterController::class, 'show'])->name('admin.register');
    Route::post('/register', [RegisterController::class, 'store']);

    // Login
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [LoginController::class, 'Adminlogin']);

    // logout 
    Route::post('/logout', [LoginController::class, 'logout'])->name('admin.logout');

    // forget password 
    Route::get('/forgetpassword', [ForgotPasswordController::class, 'create'])->name('admin.forgetpassword');
    Route::post('/forgetpassword', [ForgotPasswordController::class, 'store'])->middleware('throttle:3,60');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store']);
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // dashboard 
    Route::get('/dashboard', [DashBoardController::class, 'dashBoard'])->name('dashboard');

    // profile 
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Site Setting
    Route::get('/sitesettings', [SiteSettingController::class, 'siteSetting'])->name('sitesetting');
    Route::post('/sitesetting/update', [SiteSettingController::class, 'siteSettingUpdate'])->name('sitesetting.update');

    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('permissions', PermissionController::class);

    // Vendors
    Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
    Route::post('/vendors/{vendor}/approve', [VendorController::class, 'approve'])->name('vendors.approve');
    Route::post('/vendors/{vendor}/reject', [VendorController::class, 'reject'])->name('vendors.reject');
    Route::patch('/vendors/{vendor}/commission', [VendorController::class, 'updateCommission'])->name('vendors.commission');
    Route::delete('/vendors/{vendor}', [VendorController::class, 'destroy'])->name('vendors.destroy');

    // Categories
    Route::resource('categories', CategoryController::class);

    // Brands
    Route::resource('brands', BrandController::class);
});


// 3 way use permission 
// Route::get('/users')->middleware('permission:view users');
// v-if="$page.props.auth.permissions.includes('delete users')"
// if (!auth()->user()->can('delete users')) {
//     abort(403);
// }