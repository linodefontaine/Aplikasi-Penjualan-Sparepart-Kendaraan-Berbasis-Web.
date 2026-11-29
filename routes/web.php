<?php

use App\Http\Controllers\OwnerOperationsController as LegacyOwnerOperationsController;
use App\Http\Controllers\TenantStorefrontController;
use App\Modules\Billing\Http\Controllers\SubscriptionBillingController;
use App\Modules\Customer\Http\Controllers\CustomerBookingController;
use App\Modules\Customer\Http\Controllers\CustomerDirectoryController;
use App\Modules\Customer\Http\Controllers\CustomerPaymentController;
use App\Modules\Customer\Http\Controllers\CustomerProfileController;
use App\Modules\Customer\Http\Controllers\CustomerServiceController;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use App\Modules\Platform\Http\Controllers\LandingPageController;
use App\Modules\Platform\Http\Controllers\SuperAdminProfileController;
use App\Modules\Platform\Http\Controllers\TenantDirectoryController;
use App\Modules\Platform\Http\Controllers\TenantModerationController;
use App\Modules\Platform\Http\Controllers\TenantRegistrationController;
use App\Modules\Workshop\Http\Controllers\OwnerDashboardController;
use App\Modules\Workshop\Http\Controllers\OwnerOperationsController;
use App\Modules\Workshop\Http\Controllers\OwnerPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AREA PUBLIK & AUTENTIKASI
|--------------------------------------------------------------------------
*/

// Landing Page Publik
Route::get('/', LandingPageController::class)->name('home');

// Halaman Login & Register Publik
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
Route::get('/register/konsumen', [AuthController::class, 'showCustomerRegistrationForm'])->name('register.customer');

// Login tenant hanya tersedia setelah masuk ke akun utama.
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

Route::middleware(['auth'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/create', [TenantRegistrationController::class, 'create'])->name('create');
    Route::post('/create', [TenantRegistrationController::class, 'store'])->name('store');
});

Route::middleware(['auth', 'role:Owner'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/checkout/{invoice}', [SubscriptionBillingController::class, 'checkout'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('checkout.show');
    Route::post('/checkout/{invoice}/simulasi', [SubscriptionBillingController::class, 'simulate'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('checkout.simulate');
});

Route::middleware(['auth', 'role:Pelanggan,Owner'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/payment/{tenant}', [SubscriptionBillingController::class, 'registrationPayment'])
        ->name('payment.show');
    Route::post('/payment/{tenant}/simulasi', [SubscriptionBillingController::class, 'simulateRegistrationPayment'])
        ->name('payment.simulate');
});

/*
|--------------------------------------------------------------------------
| AREA KONSUMEN / PENGGUNA BENGKEL
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Pelanggan,Owner'])->prefix('user-menu')->name('user.')->group(function () {

    // Halaman Menu Utama Konsumen
    Route::get('/', [CustomerDirectoryController::class, 'index'])->name('menu');

    Route::post('/bengkel/{id}/pesanan', [TenantStorefrontController::class, 'storeOrder'])
        ->name('bengkel.pesanan.store');
    Route::get('/bengkel/{id}/pembayaran/{invoice}', [CustomerPaymentController::class, 'show'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('bengkel.pembayaran');
    Route::post('/bengkel/{id}/pembayaran/{invoice}/metode', [CustomerPaymentController::class, 'selectMethod'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('bengkel.pembayaran.metode');
    Route::post('/bengkel/{id}/pembayaran/{invoice}/simulasi', [CustomerPaymentController::class, 'simulate'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('bengkel.pembayaran.simulasi');
    Route::post('/bengkel/{id}/booking', [CustomerBookingController::class, 'store'])->name('bengkel.booking');

    // Halaman Cek Servis
    Route::get('/cek-servis', [CustomerServiceController::class, 'status'])->name('cek.servis');

    // Halaman Promo
    Route::get('/promo', function () {
        return view('bengkel.promo');
    })->name('promo');

    // Halaman Profil & Motor
    Route::get('/riwayat', [CustomerServiceController::class, 'history'])->name('riwayat');

    // Halaman Edit Profil & Motor
    Route::get('/profil/edit', [CustomerProfileController::class, 'edit'])->name('profil.edit');
    Route::patch('/profil/edit', [CustomerProfileController::class, 'update'])->name('profil.update');

    Route::get('/riwayat/{tenant}/{code}', [CustomerServiceController::class, 'historyDetail'])
        ->where('code', '[A-Za-z0-9-]+')
        ->name('riwayat.detail');

});

Route::get('/cari-bengkel', [CustomerDirectoryController::class, 'index'])->name('public.bengkel');
Route::get('/user-menu/bengkel/{id}', [CustomerBookingController::class, 'show'])
    ->name('user.bengkel.detail');
Route::get('/user-menu/bengkel/{id}/katalog', [TenantStorefrontController::class, 'catalog'])
    ->name('user.bengkel.katalog');

/*
|--------------------------------------------------------------------------
| AREA OWNER BENGKEL (TENANT)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Owner,Kasir,Mekanik', 'tenant.active'])->prefix('owner')->name('owner.')->group(function () {

    Route::get('/dashboard', OwnerDashboardController::class)->name('home');
    Route::get('/langganan', [SubscriptionBillingController::class, 'index'])
        ->middleware('role:Owner')
        ->name('subscription');

    Route::get('/antrean', [OwnerOperationsController::class, 'queue'])->name('antrean');

    Route::get('/kasir', [OwnerOperationsController::class, 'pos'])->name('kasir');

    Route::get('/stok', [OwnerOperationsController::class, 'stock'])->name('stok');

    Route::get('/mekanik', [OwnerOperationsController::class, 'people'])->name('mekanik');

    Route::get('/pengingat', [OwnerOperationsController::class, 'reminders'])->name('pengingat');

    Route::get('/settings', [LegacyOwnerOperationsController::class, 'settings'])
        ->middleware('role:Owner')
        ->name('settings');
    Route::put('/settings', [LegacyOwnerOperationsController::class, 'updateSettings'])
        ->middleware('role:Owner')
        ->name('settings.update');
    Route::post('/stok', [OwnerOperationsController::class, 'storePart'])
        ->middleware('role:Owner')
        ->name('stok.store');
    Route::post('/kasir/checkout', [OwnerOperationsController::class, 'checkout'])
        ->middleware('role:Owner,Kasir')
        ->name('kasir.checkout');
    Route::post('/kasir/pesanan/{sale}/konfirmasi', [LegacyOwnerOperationsController::class, 'confirmMarketplacePayment'])
        ->middleware('role:Owner,Kasir')
        ->whereNumber('sale')
        ->name('kasir.pesanan.confirm');
    Route::get('/kasir/{invoice}/pembayaran', [OwnerPaymentController::class, 'show'])
        ->middleware('role:Owner,Kasir')
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('kasir.payment.show');
    Route::post('/kasir/{invoice}/qris', [OwnerPaymentController::class, 'create'])
        ->middleware('role:Owner,Kasir')
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('kasir.payment.create');
    Route::post('/kasir/{invoice}/qris/simulasi', [OwnerPaymentController::class, 'simulate'])
        ->middleware('role:Owner,Kasir')
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('kasir.payment.simulate');
    Route::post('/kasir/{invoice}/qris/batal', [OwnerPaymentController::class, 'cancel'])
        ->middleware('role:Owner,Kasir')
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('kasir.payment.cancel');
    Route::get('/kasir/{invoice}/status-pembayaran', [OwnerPaymentController::class, 'status'])
        ->middleware('role:Owner,Kasir')
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('kasir.payment.status');
    Route::post('/mekanik', [OwnerOperationsController::class, 'storeEmployee'])
        ->middleware('role:Owner')
        ->name('mekanik.store');
    Route::post('/pengingat', [OwnerOperationsController::class, 'storeReminder'])
        ->middleware('role:Owner')
        ->name('pengingat.store');
    Route::patch('/stok/{part}', [OwnerOperationsController::class, 'adjustPartStock'])
        ->middleware('role:Owner')
        ->whereNumber('part')
        ->name('stok.adjust');
    Route::patch('/antrean/{workOrder}/status', [OwnerOperationsController::class, 'updateWorkOrderStatus'])
        ->middleware('role:Owner,Mekanik')
        ->whereNumber('workOrder')
        ->name('antrean.status');

});

/*
|--------------------------------------------------------------------------
| AREA SUPER ADMIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Super Admin'])->prefix('superadmin')->name('superadmin.')->group(function () {

    // Halaman Utama / Dashboard Superadmin (Diarahkan ke dashboard-global)
    Route::get('/dashboard', [TenantDirectoryController::class, 'adminDashboard'])->name('home');

    // Manajemen Tenant / Bengkel (Diarahkan ke dashboardsuperadmin)
    Route::get('/tenant', [TenantDirectoryController::class, 'adminIndex'])->name('tenant');
    Route::patch('/tenant/{tenant}/status', [TenantModerationController::class, 'updateStatus'])->name('tenant.status');
    Route::delete('/tenant/{tenant}', [TenantModerationController::class, 'destroy'])->name('tenant.destroy');

    Route::get('/profil', [SuperAdminProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [SuperAdminProfileController::class, 'update'])->name('profile.update');

    // Laporan Global
    Route::get('/laporan', [TenantDirectoryController::class, 'adminReport'])->name('laporan');

    // Manajemen Paket
    Route::get('/paket', [TenantDirectoryController::class, 'adminPackages'])->name('paket');

    // Pengaturan Sistem
    Route::get('/pengaturan', function () {
        return view('superadmin.pengaturan');
    })->name('pengaturan');

});
