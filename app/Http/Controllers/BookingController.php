<?php

namespace App\Http\Controllers;

use App\Models\OperationalSchedule;
use App\Models\Service;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function meta(Request $request): JsonResponse
    {
        $shop = $request->attributes->get('shop');

        abort_unless($shop, 404, 'Gerai tidak ditemukan.');

        $today = CarbonImmutable::now(
            SlotAvailabilityService::TIMEZONE
        )->startOfDay();

        return response()->json([
            'shop' => $shop,
            'shop_active' => $shop->active(),
            'today' => $today->toDateString(),
            'latest_date' => $today->addDays(30)->toDateString(),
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

    public function slots(
        Request $request,
        SlotAvailabilityService $availability
    ): JsonResponse {
        $shop = $request->attributes->get('shop');

        abort_unless($shop, 404, 'Gerai tidak ditemukan.');

        abort_unless(
            $shop->active(),
            403,
            'Gerai belum menerima booking karena paket tidak aktif.'
        );

        $today = CarbonImmutable::now(
            SlotAvailabilityService::TIMEZONE
        )->startOfDay();

        $data = $request->validate(
            [
                'service_id' => [
                    'required',
                    'integer',
                    'min:1',
                ],

                'date' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:'.$today->toDateString(),
                    'before_or_equal:'.$today
                        ->addDays(30)
                        ->toDateString(),
                ],
            ],
            [
                'service_id.required' => 'Layanan wajib dipilih.',
                'service_id.integer' => 'ID layanan tidak valid.',
                'service_id.min' => 'ID layanan tidak valid.',

                'date.required' => 'Tanggal kunjungan wajib dipilih.',
                'date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
                'date.after_or_equal' => 'Tanggal kunjungan tidak boleh sudah lewat.',
                'date.before_or_equal' => 'Tanggal kunjungan maksimal 30 hari ke depan.',
            ]
        );

        $service = Service::where('shop_id', $shop->id)
            ->where('active', true)
            ->whereKey($data['service_id'])
            ->firstOrFail();

        $result = $availability->calculate(
            $shop,
            $service,
            $data['date']
        );

        return response()->json(array_merge(
            [
                'shop' => [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'slug' => $shop->slug,
                ],
                'service' => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'duration' => $service->duration,
                ],
            ],
            $result
        ));
    }
}