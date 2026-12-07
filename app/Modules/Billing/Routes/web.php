<?php

use App\Modules\Billing\Http\Controllers\SubscriptionBillingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:Owner'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/checkout/{invoice}', [SubscriptionBillingController::class, 'checkout'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('checkout.show');
    Route::post('/checkout/{invoice}/simulasi', [SubscriptionBillingController::class, 'simulate'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('checkout.simulate');
    Route::post('/checkout/{invoice}/konfirmasi', [SubscriptionBillingController::class, 'simulate'])
        ->where('invoice', '[A-Za-z0-9-]+')
        ->name('checkout.confirm');
});

Route::middleware(['auth', 'role:Pelanggan,Owner'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/payment/{tenant}', [SubscriptionBillingController::class, 'registrationPayment'])
        ->name('payment.show');
    Route::post('/payment/{tenant}/simulasi', [SubscriptionBillingController::class, 'simulateRegistrationPayment'])
        ->name('payment.simulate');
    Route::post('/payment/{tenant}/konfirmasi', [SubscriptionBillingController::class, 'simulateRegistrationPayment'])
        ->name('payment.confirm');
});
