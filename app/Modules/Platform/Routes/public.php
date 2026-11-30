<?php

use App\Modules\Platform\Http\Controllers\LandingPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AREA PUBLIK
|--------------------------------------------------------------------------
*/

Route::get('/', LandingPageController::class)->name('home');
