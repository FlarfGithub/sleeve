<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\AiController;
use Illuminate\Support\Facades\Route;

if (app()->environment(['local', 'testing'])) {
Route::controller(DemoController::class)->prefix('demo')->middleware('throttle:120,1')->group(function () {
    Route::get('/', 'state');
    Route::post('/publish', 'publish');
    Route::post('/reservations', 'reserve');
    Route::post('/demands', 'demand');
});
}

// Local operator gateway. No provider credential or paid inference is public.
Route::prefix('ai')->controller(AiController::class)->group(function () {
    Route::post('/{operation}', 'submit')->middleware('throttle:6,1');
    Route::get('/{operation}/{requestId}/status', 'status')->middleware('throttle:60,1');
    Route::get('/{operation}/{requestId}/result', 'result')->middleware('throttle:60,1');
});
