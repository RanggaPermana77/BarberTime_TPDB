<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->middleware('shop')->group(function () {
    Route::get('session', [AuthController::class, 'session']);

    Route::post('register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1');

    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:12,1');

    Route::post(
        'forgot-password',
        [AuthController::class, 'forgotPassword']
    )->middleware('throttle:5,1');

    Route::post(
        'reset-password',
        [AuthController::class, 'resetPassword']
    )->middleware('throttle:10,1');

    Route::get('meta', [BookingController::class, 'meta']);

    Route::get('services', [BookingController::class, 'services']);

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);

        Route::patch('profile', [AuthController::class, 'profile']);

        Route::put(
            'profile/password',
            [AuthController::class, 'password']
        )->middleware('throttle:10,1');
    });
});

Route::get('/{path?}', fn () => view('app'))
    ->where('path', '(?!api(?:/|$)).*');