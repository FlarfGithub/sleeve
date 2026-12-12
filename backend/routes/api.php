<?php

use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;

Route::controller(DemoController::class)->prefix('demo')->group(function () {
    Route::get('/', 'state');
    Route::post('/publish', 'publish');
    Route::post('/reservations', 'reserve');
    Route::post('/demands', 'demand');
});
