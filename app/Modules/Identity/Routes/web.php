<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AUTENTIKASI
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
Route::get('/register/konsumen', [AuthController::class, 'showCustomerRegistrationForm'])->name('register.customer');

Route::middleware(['auth', 'role:Pelanggan,Owner'])->group(function () {
    Route::get('/tenant/login', [AuthController::class, 'showTenantLoginForm'])->name('tenant.login');
    Route::post('/tenant/login', [AuthController::class, 'loginTenant'])->name('tenant.login.proses');
});

Route::get('/superadmin/login', [AuthController::class, 'showAdminLoginForm'])->name('superadmin.login');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
Route::post('/register', [AuthController::class, 'registerCustomer'])->name('register.proses');
Route::post('/register/konsumen', [AuthController::class, 'registerCustomer'])->name('register.customer.proses');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
