<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingCreationController;
use App\Http\Controllers\BookingHistoryController;
use App\Http\Controllers\BookingPaymentController;
use App\Http\Controllers\BookingReadController;
use App\Http\Controllers\BookingVerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanTransaksiController;
use App\Http\Controllers\ManajemenBookingController;
use App\Http\Controllers\ManajemenJadwalController;
use App\Http\Controllers\ManajemenLayananController;
use App\Http\Controllers\ProfilGeraiController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SubscriptionVerificationController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::prefix('api')
    ->middleware([
        EnsureActiveAccount::class,
        'shop',
    ])
    ->group(function () {
        Route::get(
            'subscriptions/plans',
            [SubscriptionController::class, 'plans']
        );

        Route::post(
            'subscriptions/register',
            [SubscriptionController::class, 'register']
        )->middleware('throttle:5,1');

        Route::get(
            'session',
            [AuthController::class, 'session']
        );

        Route::post(
            'register',
            [AuthController::class, 'register']
        )->middleware('throttle:10,1');

        Route::post(
            'login',
            [AuthController::class, 'login']
        )->middleware('throttle:12,1');

        Route::post(
            'forgot-password',
            [AuthController::class, 'forgotPassword']
        )->middleware('throttle:5,1');

        Route::post(
            'reset-password',
            [AuthController::class, 'resetPassword']
        )->middleware('throttle:10,1');

        Route::get(
            'meta',
            [BookingController::class, 'meta']
        );

        Route::get(
            'services',
            [BookingController::class, 'services']
        );

        Route::get(
            'slots',
            [BookingController::class, 'slots']
        )->middleware('throttle:60,1');

        Route::middleware('auth')->group(function () {
            Route::get(
                'bookings',
                BookingHistoryController::class
            );

            Route::post(
                'bookings',
                BookingCreationController::class
            )->middleware('throttle:10,1');

            Route::get(
                'bookings/{bookingId}',
                BookingReadController::class
            )->whereNumber('bookingId');

            Route::post(
                'bookings/{bookingId}/payment',
                BookingPaymentController::class
            )
                ->whereNumber('bookingId')
                ->middleware('throttle:10,1');

            Route::post(
                'bookings/{bookingId}/check-payment',
                BookingVerificationController::class
            )
                ->whereNumber('bookingId')
                ->middleware('throttle:10,1');

            Route::post(
                'logout',
                [AuthController::class, 'logout']
            );

            Route::patch(
                'profile',
                [AuthController::class, 'profile']
            );

            Route::put(
                'profile/password',
                [AuthController::class, 'password']
            )->middleware('throttle:10,1');

            Route::get(
                'subscriptions/current',
                [SubscriptionController::class, 'current']
            );

            Route::post(
                'subscriptions/invoices',
                [SubscriptionController::class, 'createInvoice']
            )->middleware('throttle:10,1');

            Route::post(
                'subscriptions/invoices/{invoiceId}/payment',
                [SubscriptionController::class, 'payment']
            )
                ->whereNumber('invoiceId')
                ->middleware('throttle:10,1');

            Route::post(
                'subscriptions/invoices/{invoiceId}/check-payment',
                SubscriptionVerificationController::class
            )
                ->whereNumber('invoiceId')
                ->middleware('throttle:10,1');

            Route::get(
                'owner/dashboard',
                DashboardController::class
            );

            Route::get(
                'owner/reports/transactions',
                LaporanTransaksiController::class
            );

            Route::get(
                'owner/shop',
                [ProfilGeraiController::class, 'show']
            );

            Route::patch(
                'owner/shop',
                [ProfilGeraiController::class, 'update']
            )->middleware('throttle:20,1');

            Route::prefix('owner/bookings')->group(function () {
                Route::get(
                    '/',
                    [ManajemenBookingController::class, 'index']
                );

                Route::get(
                    '{bookingId}',
                    [ManajemenBookingController::class, 'show']
                )->whereNumber('bookingId');

                Route::patch(
                    '{bookingId}/status',
                    [ManajemenBookingController::class, 'updateStatus']
                )
                    ->whereNumber('bookingId')
                    ->middleware('throttle:20,1');
            });

            Route::get(
                'owner/schedules',
                [ManajemenJadwalController::class, 'index']
            );

            Route::put(
                'owner/schedules',
                [ManajemenJadwalController::class, 'update']
            )->middleware('throttle:20,1');

            Route::prefix('owner/services')->group(function () {
                Route::get(
                    '/',
                    [ManajemenLayananController::class, 'index']
                );

                Route::post(
                    '/',
                    [ManajemenLayananController::class, 'store']
                )->middleware('throttle:20,1');

                Route::put(
                    '{serviceId}',
                    [ManajemenLayananController::class, 'update']
                )
                    ->whereNumber('serviceId')
                    ->middleware('throttle:20,1');

                Route::delete(
                    '{serviceId}',
                    [ManajemenLayananController::class, 'destroy']
                )
                    ->whereNumber('serviceId')
                    ->middleware('throttle:20,1');
            });
        });
    });

Route::get('/{path?}', fn () => view('app'))
    ->where('path', '(?!api(?:/|$)).*');