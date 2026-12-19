<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Service;
use App\Models\Shop;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingCreationController extends Controller
{
    private const HOLD_MINUTES = 15;

    public function __invoke(
        Request $request,
        SlotAvailabilityService $availability
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'customer',
            403,
            'Booking layanan hanya dapat dibuat menggunakan akun pelanggan.'
        );

        $shop = $request->attributes->get('shop');

        abort_unless(
            $shop instanceof Shop,
            404,
            'Gerai tidak ditemukan.'
        );

        abort_unless(
            $shop->active(),
            403,
            'Gerai belum menerima booking karena paket tidak aktif.'
        );

        $data = $this->validatedData($request);
        $userId = (int) $user->id;

        return DB::transaction(function () use (
            $shop,
            $userId,
            $data,
            $availability
        ): JsonResponse {
            // Seluruh pembuatan booking pada gerai yang sama
            // harus mendapatkan penguncian gerai terlebih dahulu.
            $lockedShop = Shop::whereKey($shop->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedShop->active(),
                403,
                'Gerai belum menerima booking karena paket tidak aktif.'
            );

            // Mengunci layanan agar harga dan durasi tidak berubah
            // selama snapshot booking sedang disimpan.
            $service = Service::where('shop_id', $lockedShop->id)
                ->where('active', true)
                ->whereKey($data['service_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $databaseTimezone = config('app.timezone', 'UTC');

            $requestedStart = CarbonImmutable::createFromFormat(
                '!Y-m-d H:i',
                $data['date'].' '.$data['time'],
                SlotAvailabilityService::TIMEZONE
            );

            $startForDatabase = $requestedStart
                ->setTimezone($databaseTimezone)
                ->format('Y-m-d H:i:s');

            // Permintaan ulang untuk booking pending yang sama
            // menggunakan booking sebelumnya, tanpa menahan
            // kapasitas tambahan atau memperpanjang batas bayar.
            $existing = Booking::where(
                'shop_id',
                $lockedShop->id
            )
                ->where('user_id', $userId)
                ->where('service_id', $service->id)
                ->where('starts_at', $startForDatabase)
                ->where('status', 'pending')
                ->whereIn('payment_status', ['unpaid', 'pending'])
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $this->bookingResponse(
                    $existing,
                    $lockedShop,
                    true
                );
            }

            // Periksa kembali kapasitas setelah mendapatkan lock.
            $availabilityResult = $availability->calculate(
                $lockedShop,
                $service,
                $data['date']
            );

            $selectedSlot = collect(
                $availabilityResult['slots']
            )->firstWhere('time', $data['time']);

            abort_unless(
                $selectedSlot !== null
                    && $selectedSlot['available'],
                409,
                'Jam yang dipilih sudah tidak tersedia. Silakan periksa slot kembali.'
            );

            $startsAt = CarbonImmutable::parse(
                $selectedSlot['starts_at']
            )
                ->setTimezone($databaseTimezone)
                ->format('Y-m-d H:i:s');

            $endsAt = CarbonImmutable::parse(
                $selectedSlot['ends_at']
            )
                ->setTimezone($databaseTimezone)
                ->format('Y-m-d H:i:s');

            $price = (int) $service->price;
            $duration = (int) $service->duration;

            $booking = Booking::create([
                'shop_id' => $lockedShop->id,
                'user_id' => $userId,
                'service_id' => $service->id,
                'code' => 'BT-'.Str::upper(Str::random(16)),
                'booking_date' => $data['date'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'queue_number' => null,
                'service_name' => $service->name,
                'total' => $price,
                'payment_amount' => $price,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'expires_at' => now()->addMinutes(
                    self::HOLD_MINUTES
                ),
                'paid_at' => null,
                'snap_token' => null,
                'email_status' => 'pending',
                'email_sent_at' => null,
            ]);

            $booking->details()->create([
                'service_id' => $service->id,
                'service_name' => $service->name,
                'price' => $price,
                'duration' => $duration,
                'quantity' => 1,
                'subtotal' => $price,
            ]);

            return $this->bookingResponse(
                $booking,
                $lockedShop,
                false
            );
        }, 3);
    }

    private function validatedData(Request $request): array
    {
        $today = CarbonImmutable::now(
            SlotAvailabilityService::TIMEZONE
        )->startOfDay();

        $rules = [
            'service_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
            ],

            'date' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$today
                    ->addDays(30)
                    ->toDateString(),
            ],

            'time' => [
                'bail',
                'required',
                'date_format:H:i',
            ],
        ];

        // Data transaksi berikut ditentukan backend.
        foreach ([
            'id',
            'shop_id',
            'user_id',
            'code',
            'total',
            'payment_amount',
            'price',
            'duration',
            'service_name',
            'quantity',
            'status',
            'payment_status',
            'queue_number',
            'expires_at',
            'paid_at',
            'snap_token',
            'email_status',
            'email_sent_at',
        ] as $field) {
            $rules[$field] = ['missing'];
        }

        return $request->validate(
            $rules,
            [
                'required' => ':attribute wajib diisi.',
                'missing' => ':attribute ditentukan oleh sistem dan tidak boleh dikirim melalui formulir.',

                'service_id.integer' => 'ID layanan tidak valid.',
                'service_id.min' => 'ID layanan tidak valid.',

                'date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
                'date.after_or_equal' => 'Tanggal kunjungan tidak boleh sudah lewat.',
                'date.before_or_equal' => 'Tanggal kunjungan maksimal 30 hari ke depan.',

                'time.date_format' => 'Jam kunjungan harus menggunakan format HH:mm.',
            ],
            [
                'service_id' => 'Layanan',
                'date' => 'Tanggal kunjungan',
                'time' => 'Jam kunjungan',
                'shop_id' => 'Gerai',
                'user_id' => 'Pelanggan',
                'total' => 'Total tagihan',
                'payment_amount' => 'Nominal pembayaran',
                'queue_number' => 'Nomor antrean',
            ]
        );
    }

    private function bookingResponse(
        Booking $booking,
        Shop $shop,
        bool $reused
    ): JsonResponse {
        $booking->load('details');

        return response()->json([
            'message' => $reused
                ? 'Booking yang sama masih menunggu pembayaran. Gunakan kode booking yang sudah tersedia.'
                : 'Booking berhasil dibuat. Selesaikan pembayaran sebelum batas waktu berakhir.',
            'reused' => $reused,
            'hold_minutes' => self::HOLD_MINUTES,
            'server_time' => now()->toIso8601String(),
            'shop' => [
                'id' => $shop->id,
                'name' => $shop->name,
                'slug' => $shop->slug,
            ],
            'booking' => $booking,
        ], $reused ? 200 : 201);
    }
}