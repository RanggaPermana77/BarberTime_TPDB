<?php

namespace App\Http\Controllers;

use App\Models\OperationalSchedule;
use App\Models\Shop;
use App\Services\ShopContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManajemenJadwalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->withOwnerShop(
            $request,
            function (Shop $shop): JsonResponse {
                return response()->json([
                    'shop' => [
                        'id' => $shop->id,
                        'name' => $shop->name,
                        'slug' => $shop->slug,
                    ],
                    'schedules' => OperationalSchedule::where(
                        'shop_id',
                        $shop->id
                    )
                        ->orderBy('weekday')
                        ->get(),
                ]);
            }
        );
    }

    public function update(Request $request): JsonResponse
    {
        return $this->withOwnerShop(
            $request,
            function (Shop $shop) use ($request): JsonResponse {
                $data = $this->validatedData($request);

                return DB::transaction(
                    function () use ($shop, $data): JsonResponse {
                        $lockedShop = Shop::whereKey($shop->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        abort_unless(
                            $lockedShop->active(),
                            403,
                            'Paket gerai tidak aktif. Aktifkan atau perpanjang paket terlebih dahulu.'
                        );

                        foreach ($data['schedules'] as $schedule) {
                            OperationalSchedule::updateOrCreate(
                                [
                                    'shop_id' => $lockedShop->id,
                                    'weekday' => (int) $schedule['weekday'],
                                ],
                                [
                                    'opens_at' => $schedule['opens_at'],
                                    'closes_at' => $schedule['closes_at'],
                                    'capacity' => (int) $schedule['capacity'],
                                    'is_open' => (bool) $schedule['is_open'],
                                ]
                            );
                        }

                        $schedules = OperationalSchedule::where(
                            'shop_id',
                            $lockedShop->id
                        )
                            ->orderBy('weekday')
                            ->get();

                        return response()->json([
                            'message' => 'Jadwal operasional berhasil diperbarui.',
                            'shop' => [
                                'id' => $lockedShop->id,
                                'name' => $lockedShop->name,
                                'slug' => $lockedShop->slug,
                            ],
                            'schedules' => $schedules,
                        ]);
                    }
                );
            }
        );
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate(
            [
                'shop_id' => ['missing'],

                'schedules' => [
                    'required',
                    'array',
                    'size:7',
                ],

                'schedules.*' => [
                    'required',
                    'array:weekday,opens_at,closes_at,capacity,is_open',
                ],

                'schedules.*.weekday' => [
                    'required',
                    'integer',
                    'between:1,7',
                    'distinct',
                ],

                'schedules.*.opens_at' => [
                    'required',
                    'date_format:H:i',
                ],

                'schedules.*.closes_at' => [
                    'required',
                    'date_format:H:i',
                ],

                'schedules.*.capacity' => [
                    'required',
                    'integer',
                    'between:1,255',
                ],

                'schedules.*.is_open' => [
                    'required',
                    'boolean',
                ],
            ],
            [
                'shop_id.missing' => 'Gerai ditentukan dari akun pemilik.',

                'schedules.required' => 'Jadwal mingguan wajib dikirim.',
                'schedules.array' => 'Format jadwal harus berupa daftar.',
                'schedules.size' => 'Jadwal harus mencakup tujuh hari.',

                'schedules.*.array' => 'Kolom jadwal tidak sesuai dengan ketentuan.',

                'schedules.*.weekday.required' => 'Hari wajib diisi.',
                'schedules.*.weekday.integer' => 'Kode hari harus berupa bilangan bulat.',
                'schedules.*.weekday.between' => 'Kode hari harus berada antara 1 sampai 7.',
                'schedules.*.weekday.distinct' => 'Hari yang sama tidak boleh dikirim lebih dari sekali.',

                'schedules.*.opens_at.required' => 'Jam buka wajib diisi.',
                'schedules.*.opens_at.date_format' => 'Jam buka harus menggunakan format HH:mm.',

                'schedules.*.closes_at.required' => 'Jam tutup wajib diisi.',
                'schedules.*.closes_at.date_format' => 'Jam tutup harus menggunakan format HH:mm.',

                'schedules.*.capacity.required' => 'Kapasitas wajib diisi.',
                'schedules.*.capacity.integer' => 'Kapasitas harus berupa bilangan bulat.',
                'schedules.*.capacity.between' => 'Kapasitas harus berada antara 1 sampai 255.',

                'schedules.*.is_open.required' => 'Status buka atau tutup wajib diisi.',
                'schedules.*.is_open.boolean' => 'Status buka atau tutup tidak valid.',
            ]
        );

        $errors = [];

        foreach ($data['schedules'] as $index => $schedule) {
            if (
                (bool) $schedule['is_open']
                && $schedule['closes_at'] <= $schedule['opens_at']
            ) {
                $errors["schedules.$index.closes_at"] = [
                    'Jam tutup harus setelah jam buka untuk hari yang dibuka.',
                ];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    private function withOwnerShop(
        Request $request,
        Closure $action
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'admin' && $user->shop_id,
            403,
            'Pengelolaan jadwal hanya untuk pengelola gerai.'
        );

        $shop = Shop::findOrFail($user->shop_id);

        abort_unless(
            $shop->active(),
            403,
            'Paket gerai tidak aktif. Aktifkan atau perpanjang paket terlebih dahulu.'
        );

        $context = app(ShopContext::class);
        $previousShopId = $context->id;

        try {
            $context->id = (int) $shop->id;

            return $action($shop);
        } finally {
            $context->id = $previousShopId;
        }
    }
}