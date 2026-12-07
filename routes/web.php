<?php

use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->middleware('shop')->group(function () {
    Route::get('meta', [BookingController::class, 'meta']);

    Route::get('services', [BookingController::class, 'services']);
});

Route::get('/{path?}', fn () => view('app'))
    ->where('path', '(?!api(?:/|$)).*');