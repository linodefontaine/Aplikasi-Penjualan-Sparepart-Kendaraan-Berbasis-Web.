<?php

use App\Modules\Customer\Http\Controllers\CustomerBookingController;
use App\Modules\Customer\Http\Controllers\CustomerCartController;
use App\Modules\Customer\Http\Controllers\CustomerDirectoryController;
use App\Modules\Customer\Http\Controllers\CustomerPaymentController;
use App\Modules\Customer\Http\Controllers\CustomerProfileController;
use App\Modules\Customer\Http\Controllers\CustomerReminderController;
use App\Modules\Customer\Http\Controllers\CustomerServiceController;
use App\Modules\Customer\Http\Controllers\TenantStorefrontController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AREA KONSUMEN / PENGGUNA BENGKEL
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:Pelanggan,Owner'])->prefix('user-menu')->name('user.')->group(function () {

    // Halaman Menu Utama Konsumen
    Route::get('/', [CustomerDirectoryController::class, 'index'])->name('menu');

    Route::get('/bengkel/{id}/keranjang', [CustomerCartController::class, 'show'])->name('bengkel.keranjang');
    Route::post('/bengkel/{id}/keranjang/items', [CustomerCartController::class, 'add'])->name('bengkel.keranjang.add');
    Route::patch('/bengkel/{id}/keranjang/items/{partId}', [CustomerCartController::class, 'updateQuantity'])
        ->whereNumber('partId')
        ->name('bengkel.keranjang.quantity');
    Route::post('/bengkel/{id}/keranjang/pilihan', [CustomerCartController::class, 'updateSelection'])
        ->name('bengkel.keranjang.selection');
    Route::delete('/bengkel/{id}/keranjang/items/{partId}', [CustomerCartController::class, 'remove'])
        ->whereNumber('partId')
        ->name('bengkel.keranjang.remove');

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
    Route::post('/bengkel/{id}/pembayaran/{invoice}/konfirmasi', [CustomerPaymentController::class, 'simulate'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('bengkel.pembayaran.confirm');
    Route::post('/bengkel/{id}/booking', [CustomerBookingController::class, 'store'])->name('bengkel.booking');

    // Halaman Cek Servis
    Route::get('/cek-servis', [CustomerServiceController::class, 'status'])->name('cek.servis');
    Route::get('/pengingat', [CustomerReminderController::class, 'index'])->name('pengingat');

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
    ->middleware(['auth', 'role:Pelanggan,Owner'])
    ->name('user.bengkel.detail');
Route::get('/user-menu/bengkel/{id}/katalog', [TenantStorefrontController::class, 'catalog'])
    ->middleware(['auth', 'role:Pelanggan,Owner'])
    ->name('user.bengkel.katalog');
