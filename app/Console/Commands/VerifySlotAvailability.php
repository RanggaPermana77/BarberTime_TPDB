<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\OperationalSchedule;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopContext;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class VerifySlotAvailability extends Command
{
    protected $signature = 'barbertime:verify-slots';

    protected $description = 'Memeriksa kapasitas slot menggunakan data sementara';

    public function handle(
        SlotAvailabilityService $availability
    ): int {
        if (! app()->environment(['local', 'testing'])) {
            $this->error(
                'Pemeriksaan ini hanya dapat dijalankan pada lingkungan local atau testing.'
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
            $customer = User::withoutGlobalScope('shop')
                ->where('role', 'customer')
                ->first();

            if (! $customer) {
                throw new \RuntimeException(
                    'Diperlukan satu akun pelanggan yang sudah terdaftar.'
                );
            }

            $shop = Shop::create([
                'name' => 'Gerai Uji Kapasitas Slot',
                'slug' => 'uji-slot-'.Str::lower(Str::random(16)),
                'address' => 'Data sementara untuk pemeriksaan slot.',
                'subscription_until' => now()->addMonth(),
            ]);

            $context->id = (int) $shop->id;

            $day = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            )
                ->addDay()
                ->startOfDay();

            $date = $day->toDateString();

            $schedule = OperationalSchedule::create([
                'shop_id' => $shop->id,
                'weekday' => $day->isoWeekday(),
                'opens_at' => '09:00',
                'closes_at' => '11:00',
                'capacity' => 1,
                'is_open' => true,
            ]);

            $service = Service::create([
                'shop_id' => $shop->id,
                'name' => 'Layanan Uji A',
                'description' => 'Layanan sementara untuk pengujian.',
                'price' => 25000,
                'duration' => 30,
                'category' => 'Pengujian',
                'active' => true,
                'sample' => true,
            ]);

            $otherService = Service::create([
                'shop_id' => $shop->id,
                'name' => 'Layanan Uji B',
                'description' => 'Layanan berbeda pada gerai yang sama.',
                'price' => 30000,
                'duration' => 30,
                'category' => 'Pengujian',
                'active' => true,
                'sample' => true,
            ]);

            $databaseTimezone = config('app.timezone', 'UTC');

            $databaseTime = function (
                string $time
            ) use ($date, $databaseTimezone): string {
                return CarbonImmutable::parse(
                    $date.' '.$time,
                    SlotAvailabilityService::TIMEZONE
                )
                    ->setTimezone($databaseTimezone)
                    ->format('Y-m-d H:i:s');
            };

            $createBooking = function (
                Service $selectedService,
                string $startsAt,
                string $endsAt,
                string $status,
                string $paymentStatus,
                CarbonImmutable $expiresAt
            ) use (
                $customer,
                $date,
                $databaseTime,
                $databaseTimezone
            ): Booking {
                return Booking::create([
                    'shop_id' => $selectedService->shop_id,
                    'user_id' => $customer->id,
                    'service_id' => $selectedService->id,
                    'code' => 'TEST-SLOT-'.Str::upper(Str::random(16)),
                    'booking_date' => $date,
                    'starts_at' => $databaseTime($startsAt),
                    'ends_at' => $databaseTime($endsAt),
                    'queue_number' => null,
                    'service_name' => $selectedService->name,
                    'total' => $selectedService->price,
                    'payment_amount' => $selectedService->price,
                    'status' => $status,
                    'payment_status' => $paymentStatus,
                    'expires_at' => $expiresAt
                        ->setTimezone($databaseTimezone)
                        ->format('Y-m-d H:i:s'),
                    'paid_at' => $paymentStatus === 'paid'
                        ? now()
                        : null,
                    'snap_token' => null,
                    'email_status' => 'pending',
                    'email_sent_at' => null,
                ]);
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

                $passed = $slot !== null
                    && $slot['remaining'] === $expectedRemaining
                    && $slot['available'] === (
                        $expectedRemaining > 0
                    );

                $actual = $slot['remaining'] ?? 'slot tidak ditemukan';

                $record(
                    $name,
                    $passed,
                    'Sisa diharapkan: '.$expectedRemaining
                    .'; hasil: '.$actual
                );
            };

            $checkSlot(
                'Tanpa booking, kapasitas tersedia',
                '09:00',
                1
            );

            $bookingA = $createBooking(
                $service,
                '09:00',
                '09:30',
                'pending',
                'unpaid',
                CarbonImmutable::now()->addMinutes(15)
            );

            $checkSlot(
                'Pending belum kedaluwarsa menahan kapasitas',
                '09:00',
                0
            );

            $checkSlot(
                'Booking selesai 09:30 tidak menghalangi mulai 09:30',
                '09:30',
                1
            );

            $bookingA->forceFill([
                'expires_at' => now()->subMinute(),
            ])->save();

            $checkSlot(
                'Pending kedaluwarsa melepas kapasitas',
                '09:00',
                1
            );

            $bookingA->forceFill([
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'paid_at' => now(),
            ])->save();

            $checkSlot(
                'Booking lunas tetap memakai kapasitas',
                '09:00',
                0
            );

            $bookingA->forceFill([
                'status' => 'cancelled',
            ])->save();

            $checkSlot(
                'Booking dibatalkan tidak memakai kapasitas',
                '09:00',
                1
            );

            $schedule->forceFill([
                'capacity' => 2,
            ])->save();

            $bookingA->forceFill([
                'status' => 'confirmed',
            ])->save();

            $checkSlot(
                'Kapasitas dua dengan satu booking menyisakan satu',
                '09:00',
                1
            );

            $bookingB = $createBooking(
                $otherService,
                '09:15',
                '09:45',
                'confirmed',
                'paid',
                CarbonImmutable::now()->addMinutes(15)
            );

            $checkSlot(
                'Layanan berbeda tetap memakai kapasitas gerai yang sama',
                '09:00',
                0
            );

            $checkSlot(
                'Kapasitas kembali setelah kedua booking selesai',
                '09:45',
                2
            );

            $bookingB->forceFill([
                'starts_at' => $databaseTime('09:30'),
                'ends_at' => $databaseTime('10:00'),
            ])->save();

            $checkSlot(
                'Dua booking berurutan tidak dihitung bersamaan',
                '09:15',
                1
            );

            $otherService->forceFill([
                'duration' => 150,
            ])->save();

            $tooLong = $availability->calculate(
                $shop,
                $otherService,
                $date
            );

            $record(
                'Durasi melebihi jam operasional tidak menghasilkan slot',
                $tooLong['slots'] === []
                    && $tooLong['message']
                        === 'Durasi layanan melebihi jam operasional.'
            );

            $schedule->forceFill([
                'is_open' => false,
            ])->save();

            $closed = $availability->calculate(
                $shop,
                $service,
                $date
            );

            $record(
                'Hari tutup tidak menghasilkan slot',
                $closed['is_open'] === false
                    && $closed['slots'] === []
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
                'Ada pemeriksaan yang belum lolos.'
            );

            return self::FAILURE;
        }

        $this->info(
            'Seluruh pemeriksaan kapasitas slot berhasil.'
        );

        return self::SUCCESS;
    }
}