<?php

use App\Http\Controllers\AttributionController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\JackpotDemoController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::view('/album-demo', 'album-demo')->name('albums.demo');
Route::get('/r/{opaqueId}', [AttributionController::class, 'redirect'])
    ->middleware('throttle:90,1')->name('campaign.redirect');
Route::get('/fan/{opaqueId}', [AttributionController::class, 'landing'])->name('campaign.landing');

// Jackpot Engine Demo UI
Route::get('/jackpot-demo', [JackpotDemoController::class, 'index'])->name('jackpot.demo');

Route::get('/', function (DemoController $demo) {
    if (! request()->header('X-Inertia') && ! file_exists(public_path('build/manifest.json'))) {
        return redirect('/api/demo');
    }

    return Inertia::render('Sleeve', ['initial' => $demo->state()]);
});
