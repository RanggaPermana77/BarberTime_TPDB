<?php

namespace App\Console\Commands;

use App\Http\Controllers\BookingCreationController;
use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\OperationalSchedule;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopContext;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class VerifyBookingCreation extends Command
{
    protected $signature = 'barbertime:verify-bookings';

    protected $description = 'Memeriksa pembuatan booking dan penahanan kapasitas';

    public function handle(
        BookingCreationController $controller,
        SlotAvailabilityService $availability
    ): int {
        if (! app()->environment(['local', 'testing'])) {
            $this->error(
                'Pemeriksaan hanya dapat dijalankan pada lingkungan local atau testing.'
            );

            return self::FAILURE;
        }

        $context = app(ShopContext::class);
        $previousShopId = $context->id;

        $rows = [];
        $failed = false;

        $record = function (
            string $name,
            bool $passed,
            string $detail = ''
        ) use (&$rows, &$failed): void {
            $rows[] = [
                $name,
                $passed ? 'LULUS' : 'GAGAL',
                $detail,
            ];

            if (! $passed) {
                $failed = true;
            }
        };

        DB::beginTransaction();

        try {
            $customers = User::withoutGlobalScope('shop')
                ->where('role', 'customer')
                ->orderBy('id')
                ->limit(2)
                ->get();

            if ($customers->count() < 2) {
                throw new RuntimeException(
                    'Diperlukan minimal dua akun pelanggan yang sudah terdaftar.'
                );
            }

            $firstCustomer = $customers[0];
            $secondCustomer = $customers[1];

            $shop = Shop::create([
                'name' => 'Gerai Uji Booking',
                'slug' => 'uji-booking-'.Str::lower(Str::random(16)),
                'address' => 'Data sementara pengujian booking.',
                'subscription_until' => now()->addMonth(),
            ]);

            $context->id = (int) $shop->id;

            $day = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            )
                ->addDay()
                ->startOfDay();

            $date = $day->toDateString();

            OperationalSchedule::create([
                'shop_id' => $shop->id,
                'weekday' => $day->isoWeekday(),
                'opens_at' => '09:00',
                'closes_at' => '11:00',
                'capacity' => 1,
                'is_open' => true,
            ]);

            $service = Service::create([
                'shop_id' => $shop->id,
                'name' => 'Layanan Uji Booking',
                'description' => 'Layanan sementara untuk pengujian.',
                'price' => 25000,
                'duration' => 30,
                'category' => 'Pengujian',
                'active' => true,
                'sample' => true,
            ]);

            $originalName = $service->name;
            $originalPrice = (int) $service->price;
            $originalDuration = (int) $service->duration;

            $submit = function (
                User $customer,
                string $time
            ) use (
                $controller,
                $availability,
                $shop,
                $service,
                $date
            ): array {
                $request = Request::create(
                    '/api/bookings',
                    'POST',
                    [
                        'service_id' => $service->id,
                        'date' => $date,
                        'time' => $time,
                    ],
                    [],
                    [],
                    [
                        'HTTP_ACCEPT' => 'application/json',
                    ]
                );

                $request->setUserResolver(
                    fn ($guard = null) => $customer
                );

                $request->attributes->set('shop', $shop);

                try {
                    $response = $controller(
                        $request,
                        $availability
                    );

                    return [
                        'status' => $response->getStatusCode(),
                        'data' => $response->getData(true),
                    ];
                } catch (ValidationException $exception) {
                    return [
                        'status' => 422,
                        'data' => [
                            'message' => $exception->getMessage(),
                            'errors' => $exception->errors(),
                        ],
                    ];
                } catch (HttpExceptionInterface $exception) {
                    return [
                        'status' => $exception->getStatusCode(),
                        'data' => [
                            'message' => $exception->getMessage(),
                        ],
                    ];
                }
            };

            $checkSlot = function (
                string $name,
                string $time,
                int $expectedRemaining
            ) use (
                $availability,
                $shop,
                $service,
                $date,
                $record
            ): void {
                $result = $availability->calculate(
                    $shop,
                    $service,
                    $date
                );

                $slot = collect($result['slots'])
                    ->firstWhere('time', $time);

                $actual = $slot['remaining'] ?? null;

                $record(
                    $name,
                    $slot !== null
                        && $actual === $expectedRemaining
                        && $slot['available'] === (
                            $expectedRemaining > 0
                        ),
                    'Sisa diharapkan: '.$expectedRemaining
                    .'; hasil: '.($actual ?? 'slot tidak ditemukan')
                );
            };

            // 1. Membuat booking pertama.
            $first = $submit($firstCustomer, '09:00');
            $firstData = $first['data']['booking'] ?? null;

            $record(
                'Membuat booking baru',
                $first['status'] === 201
                    && ! empty($firstData['id']),
                'HTTP '.$first['status']
            );

            if (empty($firstData['id'])) {
                throw new RuntimeException(
                    'Booking pertama gagal dibuat: '
                    .($first['data']['message'] ?? 'Respons tidak lengkap.')
                );
            }

            $firstId = (int) $firstData['id'];
            $firstCode = $firstData['code'];
            $firstDeadline = $firstData['expires_at'];
            $detail = $firstData['details'][0] ?? [];

            // 2. Status awal dan snapshot.
            $record(
                'Status awal, antrean kosong, dan snapshot sesuai',
                $firstData['status'] === 'pending'
                    && $firstData['payment_status'] === 'unpaid'
                    && $firstData['queue_number'] === null
                    && $firstData['total'] === $originalPrice
                    && count($firstData['details'] ?? []) === 1
                    && ($detail['service_name'] ?? null) === $originalName
                    && ($detail['price'] ?? null) === $originalPrice
                    && ($detail['duration'] ?? null) === $originalDuration
                    && ($detail['quantity'] ?? null) === 1
                    && ($detail['subtotal'] ?? null) === $originalPrice
            );

            // 3. Booking pending menahan kapasitas.
            $checkSlot(
                'Booking pending menahan kapasitas',
                '09:00',
                0
            );

            // 4. Pelanggan lain tidak dapat mengambil slot penuh.
            $full = $submit($secondCustomer, '09:00');

            $record(
                'Pelanggan lain ditolak saat kapasitas penuh',
                $full['status'] === 409,
                'HTTP '.$full['status']
            );

            // 5. Permintaan ditolak tidak menambah baris transaksi.
            $record(
                'Penolakan tidak menambah booking atau rincian',
                Booking::where('shop_id', $shop->id)->count() === 1
                    && DetailBooking::where(
                        'booking_id',
                        $firstId
                    )->count() === 1
            );

            // 6. Pengulangan menggunakan booking lama.
            $repeated = $submit($firstCustomer, '09:00');
            $repeatedData = $repeated['data']['booking'] ?? [];

            $record(
                'Permintaan ulang tidak membuat atau memperpanjang booking',
                $repeated['status'] === 200
                    && ($repeated['data']['reused'] ?? false) === true
                    && ($repeatedData['id'] ?? null) === $firstId
                    && ($repeatedData['code'] ?? null) === $firstCode
                    && ($repeatedData['expires_at'] ?? null) === $firstDeadline
                    && Booking::where(
                        'shop_id',
                        $shop->id
                    )->count() === 1,
                'HTTP '.$repeated['status']
            );

            // 7. Jam berbeda yang masih bertumpang tindih ditolak.
            $overlap = $submit($secondCustomer, '09:15');

            $record(
                'Menolak interval yang bertumpang tindih',
                $overlap['status'] === 409,
                'HTTP '.$overlap['status']
            );

            // 8. Mulai tepat setelah booking sebelumnya selesai.
            $adjacent = $submit($secondCustomer, '09:30');
            $adjacentId = $adjacent['data']['booking']['id'] ?? null;

            $record(
                'Booking berurutan dapat dibuat',
                $adjacent['status'] === 201
                    && $adjacentId !== null,
                'HTTP '.$adjacent['status']
            );

            if ($adjacentId === null) {
                throw new RuntimeException(
                    'Booking berurutan belum berhasil dibuat.'
                );
            }

            // Mengubah batas waktu hanya pada data uji sementara.
            $firstBooking = Booking::whereKey($firstId)
                ->firstOrFail();

            $firstBooking->forceFill([
                'expires_at' => now()->subMinute(),
            ])->save();

            // 9. Pending kedaluwarsa tidak memakai kapasitas.
            $checkSlot(
                'Kapasitas kembali setelah pending kedaluwarsa',
                '09:00',
                1
            );

            // 10. Pelanggan dapat membuat booking baru.
            $replacement = $submit($secondCustomer, '09:00');
            $replacementData = $replacement['data']['booking'] ?? [];

            $record(
                'Slot kedaluwarsa dapat dipesan kembali',
                $replacement['status'] === 201
                    && ! empty($replacementData['id'])
                    && $replacementData['id'] !== $firstId
                    && $replacementData['code'] !== $firstCode,
                'HTTP '.$replacement['status']
            );

            if (empty($replacementData['id'])) {
                throw new RuntimeException(
                    'Booking pengganti belum berhasil dibuat.'
                );
            }

            $replacementBooking = Booking::whereKey(
                $replacementData['id']
            )->firstOrFail();

            // Simulasi status lunas untuk menguji pemakaian kapasitas.
            $replacementBooking->forceFill([
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'paid_at' => now(),
                'expires_at' => now()->subMinute(),
            ])->save();

            // 11. Booking lunas tetap memakai kapasitas.
            $paidConflict = $submit($firstCustomer, '09:00');

            $record(
                'Booking lunas tetap menghalangi pemesanan saat penuh',
                $paidConflict['status'] === 409,
                'HTTP '.$paidConflict['status']
            );

            $replacementBooking->forceFill([
                'status' => 'cancelled',
            ])->save();

            // 12. Pembatalan melepaskan kapasitas.
            $checkSlot(
                'Booking dibatalkan melepas kapasitas',
                '09:00',
                1
            );

            // 13. Snapshot tidak mengikuti perubahan katalog.
            $service->forceFill([
                'name' => 'Layanan Uji Setelah Diubah',
                'price' => 35000,
                'duration' => 45,
            ])->save();

            $savedBooking = Booking::whereKey($adjacentId)
                ->firstOrFail();

            $savedDetail = $savedBooking->details()->firstOrFail();

            $record(
                'Snapshot booking tetap setelah katalog berubah',
                $savedBooking->service_name === $originalName
                    && $savedBooking->total === $originalPrice
                    && $savedDetail->service_name === $originalName
                    && $savedDetail->price === $originalPrice
                    && $savedDetail->duration === $originalDuration
                    && $savedDetail->subtotal === $originalPrice
            );
        } catch (Throwable $exception) {
            $failed = true;

            $rows[] = [
                'Pelaksanaan pemeriksaan',
                'GAGAL',
                $exception->getMessage(),
            ];
        } finally {
            DB::rollBack();
            $context->id = $previousShopId;
        }

        $this->table(
            ['Pengujian', 'Hasil', 'Keterangan'],
            $rows
        );

        $this->info(
            'Transaksi dibatalkan. Data sementara pengujian tidak disimpan.'
        );

        if ($failed) {
            $this->error(
                'Ada pemeriksaan booking yang belum lolos.'
            );

            return self::FAILURE;
        }

        $this->info(
            'Seluruh pemeriksaan pembuatan booking berhasil.'
        );

        return self::SUCCESS;
    }
}