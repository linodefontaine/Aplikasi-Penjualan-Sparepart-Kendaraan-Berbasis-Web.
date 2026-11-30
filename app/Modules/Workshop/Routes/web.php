<?php

use App\Http\Controllers\OwnerOperationsController as LegacyOwnerOperationsController;
use App\Modules\Billing\Http\Controllers\SubscriptionBillingController;
use App\Modules\Workshop\Http\Controllers\OwnerDashboardController;
use App\Modules\Workshop\Http\Controllers\OwnerOperationsController;
use App\Modules\Workshop\Http\Controllers\OwnerPaymentController;
use Illuminate\Support\Facades\Route;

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
