<?php

use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (DemoController $demo) {
    if (! request()->header('X-Inertia') && ! file_exists(public_path('build/manifest.json'))) {
        return redirect('/api/demo');
    }

    return Inertia::render('Sleeve', ['initial' => $demo->state()]);
});
