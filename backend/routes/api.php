<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\JackpotController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\AttributionController;
use Illuminate\Support\Facades\Route;

Route::controller(DemoController::class)->prefix('demo')->group(function () {
    Route::get('/', 'state');
    Route::post('/publish', 'publish');
    Route::post('/reservations', 'reserve');
    Route::post('/demands', 'demand');
});

// Local operator gateway. No provider credential or paid inference is public.
Route::prefix('ai')->controller(AiController::class)->group(function () {
    Route::post('/{operation}', 'submit')->middleware('throttle:6,1');
    Route::get('/{operation}/{requestId}/status', 'status')->middleware('throttle:60,1');
    Route::get('/{operation}/{requestId}/result', 'result')->middleware('throttle:60,1');
});

// Jackpot Engine API v1
Route::prefix('v1')->group(function () {
    // Asset management
    Route::controller(AssetController::class)->group(function () {
        Route::get('/releases/{releaseId}/assets', 'index');
        Route::post('/releases/{releaseId}/assets', 'upload');
    });

    // Jackpot projects and rendering
    Route::controller(JackpotController::class)->group(function () {
        Route::post('/releases/{releaseId}/jackpot', 'generate');
        Route::get('/jackpot/{projectId}', 'show');
        Route::post('/jackpot/{projectId}/variants/{variantId}/render', 'render');
    });

    // Job status
    Route::get('/jobs/{jobId}', [JobController::class, 'status']);

    // Campaign attribution
    Route::controller(AttributionController::class)->group(function () {
        Route::post('/campaign/links', 'createLink');
        Route::post('/campaign/track', 'trackEvent');
        Route::get('/campaign/analytics/{projectId}', 'analytics');
    });
});

// Attribution redirect (short URL)
Route::get('/r/{opaqueId}', [AttributionController::class, 'redirect'])->middleware('throttle:90,1');

require __DIR__.'/auth.php';
require __DIR__.'/albums.php';
