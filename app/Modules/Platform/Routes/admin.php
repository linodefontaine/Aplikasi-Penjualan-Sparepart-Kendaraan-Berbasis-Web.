<?php

use App\Modules\Platform\Http\Controllers\SuperAdminProfileController;
use App\Modules\Platform\Http\Controllers\SubscriptionPlanController;
use App\Modules\Platform\Http\Controllers\TenantDirectoryController;
use App\Modules\Platform\Http\Controllers\TenantModerationController;
use Illuminate\Support\Facades\Route;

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
    Route::get('/tenant/{tenant}/edit', [TenantModerationController::class, 'edit'])->name('tenant.edit');
    Route::patch('/tenant/{tenant}', [TenantModerationController::class, 'update'])->name('tenant.update');
    Route::patch('/tenant/{tenant}/status', [TenantModerationController::class, 'updateStatus'])->name('tenant.status');
    Route::delete('/tenant/{tenant}', [TenantModerationController::class, 'destroy'])->name('tenant.destroy');

    Route::get('/profil', [SuperAdminProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [SuperAdminProfileController::class, 'update'])->name('profile.update');

    // Laporan Global
    Route::get('/laporan', [TenantDirectoryController::class, 'adminReport'])->name('laporan');

    // Manajemen Paket
    Route::get('/paket', [TenantDirectoryController::class, 'adminPackages'])->name('paket');
    Route::get('/paket/create', [SubscriptionPlanController::class, 'create'])->name('paket.create');
    Route::post('/paket', [SubscriptionPlanController::class, 'store'])->name('paket.store');
    Route::get('/paket/{slug}/edit', [SubscriptionPlanController::class, 'edit'])->name('paket.edit');
    Route::patch('/paket/{slug}', [SubscriptionPlanController::class, 'update'])->name('paket.update');
    Route::delete('/paket/{slug}', [SubscriptionPlanController::class, 'destroy'])->name('paket.destroy');

    // Pengaturan Sistem
    Route::get('/pengaturan', function () {
        return view('superadmin.pengaturan');
    })->name('pengaturan');

});
