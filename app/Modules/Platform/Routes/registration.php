<?php

use App\Modules\Platform\Http\Controllers\TenantRegistrationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/create', [TenantRegistrationController::class, 'create'])->name('create');
    Route::post('/create', [TenantRegistrationController::class, 'store'])->name('store');
});
