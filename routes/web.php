<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LocationController;

Route::get('/', function () {
    return view('welcome');
});

// Phone Location Tracking Routes
Route::get('/tracking', [LocationController::class, 'index'])->name('tracking.index');
