<?php

namespace App\Http\Controllers;

use App\Models\OperationalSchedule;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function meta(Request $request): JsonResponse
    {
        $shop = $request->attributes->get('shop');

        abort_unless($shop, 404, 'Gerai tidak ditemukan.');

        return response()->json([
            'shop' => $shop,
            'shop_active' => $shop->active(),
            'today' => now()->toDateString(),
            'latest_date' => now()->addDays(30)->toDateString(),
            'timezone' => 'WIB',
            'payment_policy' => config('barbertime.payment_policy'),
            'payment_percentage' => config('barbertime.payment_percentage'),
            'payment_mode' => config('barbertime.payment_driver'),
            'email_mode' => config('mail.default'),
            'schedules' => OperationalSchedule::orderBy('weekday')->get(),
        ]);
    }

    public function services(): JsonResponse
    {
        return response()->json([
            'services' => Service::where('active', true)
                ->orderBy('id')
                ->get(),
        ]);
    }
}