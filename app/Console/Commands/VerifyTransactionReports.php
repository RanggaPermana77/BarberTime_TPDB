<?php

namespace App\Console\Commands;

use App\Http\Controllers\LaporanTransaksiController;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopContext;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class VerifyTransactionReports extends Command
{
    protected $signature = 'barbertime:verify-transaction-reports';

    protected $description =
        'Memeriksa laporan transaksi dengan data sementara';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error(
                'Pengujian hanya boleh dijalankan pada local atau testing.'
            );

            return self::FAILURE;
        }

        $context = app(ShopContext::class);
        $originalShopId = $context->id;
        $originalTransactionLevel = DB::transactionLevel();

        $results = [];
        $exitCode = self::FAILURE;

        $check = function (
            string $name,
            bool $passed
        ) use (&$results): void {
            $results[] = [
                $name,
                $passed ? 'LULUS' : 'GAGAL',
            ];

            if (! $passed) {
                throw new RuntimeException(
                    'Pengujian gagal: '.$name
                );
            }
        };

        $expectFailure = function (
            string $name,
            int $expected,
            callable $action
        ) use ($check): void {
            $actual = null;

            try {
                $action();
            } catch (ValidationException $exception) {
                $actual = $exception->status;
            } catch (HttpExceptionInterface $exception) {
                $actual = $exception->getStatusCode();
            }

            $check(
                $name.' (HTTP '.$expected.')',
                $actual === $expected
            );
        };

        try {
            DB::beginTransaction();

            $suffix = Str::lower(Str::random(12));
            $password = Hash::make(Str::random(40));

            $shopA = Shop::create([
                'name' => 'Gerai Uji Laporan A',
                'slug' => 'report-a-'.$suffix,
                'address' => 'Data sementara',
                'subscription_until' => now()->addMonth(),
            ]);

            $shopB = Shop::create([
                'name' => 'Gerai Uji Laporan B',
                'slug' => 'report-b-'.$suffix,
                'address' => 'Data sementara',
                'subscription_until' => now()->addMonth(),
            ]);

            $makeOwner = function (
                Shop $shop,
                string $label
            ) use ($suffix, $password): User {
                return User::forceCreate([
                    'name' => 'Pengelola Uji Laporan '.$label,
                    'email' => 'report-owner-'
                        .$label.'-'.$suffix.'@example.test',
                    'password' => $password,
                    'role' => 'admin',
                    'shop_id' => $shop->id,
                    'is_active' => true,
                ]);
            };

            $ownerA = $makeOwner($shopA, 'a');
            $ownerB = $makeOwner($shopB, 'b');

            $customer = User::forceCreate([
                'name' => 'Pelanggan Uji Laporan',
                'email' => 'report-customer-'
                    .$suffix.'@example.test',
                'password' => $password,
                'role' => 'customer',
                'shop_id' => null,
                'is_active' => true,
            ]);

            $makeService = function (
                Shop $shop
            ) use ($context): Service {
                $context->id = (int) $shop->id;

                return Service::create([
                    'name' => 'Layanan Uji Laporan',
                    'description' => 'Data sementara',
                    'price' => 25000,
                    'duration' => 30,
                    'category' => 'Potong rambut',
                    'active' => true,
                ]);
            };

            $serviceA = $makeService($shopA);
            $serviceB = $makeService($shopB);

            $toDatabaseTime = fn (string $value) =>
                CarbonImmutable::parse(
                    $value,
                    SlotAvailabilityService::TIMEZONE
                )->setTimezone(
                    config('app.timezone', 'UTC')
                );

            /*
             * Semua kunjungan sengaja dijadwalkan pada Maret.
             * Laporan Februari harus mengikuti paid_at,
             * bukan tanggal kunjungan.
             */
            $makeBooking = function (
                Shop $shop,
                Service $service,
                ?string $paidAt,
                int $amount,
                array $overrides = []
            ) use (
                $context,
                $customer,
                $toDatabaseTime
            ): Booking {
                $context->id = (int) $shop->id;

                $startsAt = $toDatabaseTime(
                    '2028-03-05 10:00:00'
                );

                $booking = Booking::create(array_replace([
                    'user_id' => $customer->id,
                    'service_id' => $service->id,
                    'code' => 'BT-REPORT-'.Str::upper(
                        Str::random(14)
                    ),
                    'booking_date' => '2028-03-05',
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes(30),
                    'service_name' => 'Snapshot Layanan Laporan',
                    'total' => $amount,
                    'payment_amount' => $amount,
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'queue_number' => null,
                    'expires_at' => $startsAt->subHour(),
                    'paid_at' => $paidAt === null
                        ? null
                        : $toDatabaseTime($paidAt),
                    'snap_token' => null,
                    'email_status' => 'pending',
                    'email_sent_at' => null,
                ], $overrides));

                $booking->details()->create([
                    'service_id' => $service->id,
                    'service_name' => $booking->service_name,
                    'price' => $amount,
                    'duration' => 30,
                    'quantity' => 1,
                    'subtotal' => $amount,
                ]);

                return $booking;
            };

            $firstOfMonth = $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-01 00:00:00',
                7000
            );

            $previousMonth = $makeBooking(
                $shopA,
                $serviceA,
                '2028-01-31 23:59:59',
                8000
            );

            $nextMonth = $makeBooking(
                $shopA,
                $serviceA,
                '2028-03-01 00:00:00',
                9000
            );

            $firstOfDay = $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 00:00:00',
                10000
            );

            $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 12:00:00',
                20000,
                ['status' => 'in_progress']
            );

            $lastOfDay = $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 23:59:59',
                30000,
                ['status' => 'completed']
            );

            $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 13:00:00',
                40000,
                ['status' => 'cancelled']
            );

            $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 14:00:00',
                50000,
                ['status' => 'payment_review']
            );

            /*
             * Status cancelled dengan payment_status review
             * masuk peninjauan, sehingga tidak dihitung ganda.
             */
            $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 15:00:00',
                60000,
                [
                    'status' => 'cancelled',
                    'payment_status' => 'review',
                ]
            );

            /*
             * Data berikut tidak memenuhi kriteria laporan.
             */
            $excluded = [];

            $excluded[] = $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 16:00:00',
                70000,
                [
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                ]
            );

            $excluded[] = $makeBooking(
                $shopA,
                $serviceA,
                null,
                80000
            );

            $excluded[] = $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 17:00:00',
                90000,
                ['status' => 'pending']
            );

            $excluded[] = $makeBooking(
                $shopA,
                $serviceA,
                '2028-02-29 18:00:00',
                100000,
                ['status' => 'expired']
            );

            /*
             * Tambahan transaksi membuat daftar melewati
             * batas 10 transaksi per halaman.
             */
            for ($minute = 1; $minute <= 9; $minute++) {
                $makeBooking(
                    $shopA,
                    $serviceA,
                    sprintf(
                        '2028-02-29 12:%02d:00',
                        $minute
                    ),
                    1000
                );
            }

            $otherShopBooking = $makeBooking(
                $shopB,
                $serviceB,
                '2028-02-29 12:00:00',
                999000
            );

            $fixtureIds = Booking::withoutGlobalScope('shop')
                ->whereIn('shop_id', [$shopA->id, $shopB->id])
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $bookingSnapshot = fn (): array =>
                Booking::withoutGlobalScope('shop')
                    ->whereIn('id', $fixtureIds)
                    ->orderBy('id')
                    ->get()
                    ->toArray();

            $before = $bookingSnapshot();

            $controller = app(
                LaporanTransaksiController::class
            );

            /*
             * Pemanggilan controller langsung memeriksa
             * logika laporan. Middleware HTTP telah diuji
             * melalui browser pada langkah sebelumnya.
             */
            $readReport = function (
                array $query,
                ?User $actor = null,
                ?Shop $requestShop = null
            ) use (
                $context,
                $ownerA,
                $shopA,
                $controller
            ): array {
                $actor ??= $ownerA;
                $requestShop ??= $shopA;

                $context->id = (int) $requestShop->id;

                $request = Request::create(
                    '/api/owner/reports/transactions',
                    'GET',
                    $query,
                    [],
                    [],
                    [
                        'HTTP_ACCEPT' => 'application/json',
                        'HTTP_X_SHOP_ID' =>
                            (string) $requestShop->id,
                    ]
                );

                $request->setUserResolver(
                    fn () => $actor
                );

                $request->attributes->set(
                    'shop',
                    $requestShop
                );

                $response = $controller($request);

                if ($response->getStatusCode() !== 200) {
                    throw new RuntimeException(
                        'Respons laporan tidak berstatus 200.'
                    );
                }

                return $response->getData(true);
            };

            $dailyQuery = [
                'type' => 'daily',
                'date' => '2028-02-29',
            ];

            $expectedDaily = [
                'transactions_total' => 15,
                'payments_count' => 12,
                'payments_amount' => 69000,
                'cancelled_payments_count' => 1,
                'cancelled_payments_amount' => 40000,
                'review_payments_count' => 2,
                'review_payments_amount' => 110000,
            ];

            $daily = $readReport($dailyQuery);

            $check(
                'Ringkasan harian memisahkan tiga kategori pembayaran',
                $daily['summary'] === $expectedDaily
            );

            $check(
                'Laporan harian menggunakan tanggal dan zona WIB',
                $daily['period']['start_date'] === '2028-02-29'
                    && $daily['period']['end_date'] === '2028-02-29'
                    && $daily['period']['timezone']
                        === SlotAvailabilityService::TIMEZONE
                    && count($daily['daily']) === 1
                    && $daily['daily'][0]['date'] === '2028-02-29'
            );

            $secondPage = $readReport(array_replace(
                $dailyQuery,
                ['page' => 2]
            ));

            $check(
                'Pagination membagi 15 transaksi menjadi 10 dan 5',
                count($daily['transactions']) === 10
                    && count($secondPage['transactions']) === 5
                    && $daily['pagination']['total'] === 15
                    && $daily['pagination']['last_page'] === 2
                    && $daily['pagination']['has_more_pages'] === true
                    && $secondPage['pagination']['current_page'] === 2
                    && $secondPage['pagination']['has_more_pages']
                        === false
            );

            $check(
                'Ringkasan tidak berubah saat pindah halaman',
                $secondPage['summary'] === $expectedDaily
            );

            $allDailyRows = array_merge(
                $daily['transactions'],
                $secondPage['transactions']
            );

            $allDailyIds = array_column(
                $allDailyRows,
                'id'
            );

            $check(
                'Pagination tidak menggandakan atau melewatkan transaksi',
                count($allDailyIds) === 15
                    && count(array_unique($allDailyIds)) === 15
            );

            $check(
                'Batas awal dan akhir hari WIB termasuk laporan',
                in_array($firstOfDay->id, $allDailyIds, true)
                    && in_array($lastOfDay->id, $allDailyIds, true)
                    && ! in_array(
                        $firstOfMonth->id,
                        $allDailyIds,
                        true
                    )
                    && ! in_array(
                        $nextMonth->id,
                        $allDailyIds,
                        true
                    )
            );

            $excludedIds = array_map(
                fn (Booking $booking): int => (int) $booking->id,
                $excluded
            );

            $check(
                'Unpaid, tanpa paid_at, pending dan expired tidak masuk',
                count(array_intersect(
                    $excludedIds,
                    $allDailyIds
                )) === 0
            );

            $check(
                'Laporan mengikuti pembayaran, bukan tanggal kunjungan',
                collect($allDailyRows)->every(
                    fn (array $row): bool =>
                        $row['booking_date'] === '2028-03-05'
                )
            );

            $check(
                'Kategori transaksi tidak saling menghitung ganda',
                collect($allDailyRows)
                    ->where('category', 'recognized')
                    ->count() === 12
                    && collect($allDailyRows)
                        ->where('category', 'cancelled')
                        ->count() === 1
                    && collect($allDailyRows)
                        ->where('category', 'review')
                        ->count() === 2
            );

            $monthly = $readReport([
                'type' => 'monthly',
                'month' => '2028-02',
            ]);

            $expectedMonthly = array_replace(
                $expectedDaily,
                [
                    'transactions_total' => 16,
                    'payments_count' => 13,
                    'payments_amount' => 76000,
                ]
            );

            $check(
                'Ringkasan bulanan menghitung seluruh transaksi Februari',
                $monthly['summary'] === $expectedMonthly
            );

            $expectedDates = [];

            for ($day = 1; $day <= 29; $day++) {
                $expectedDates[] = sprintf(
                    '2028-02-%02d',
                    $day
                );
            }

            $check(
                'Februari tahun kabisat memiliki 29 baris berurutan',
                array_column($monthly['daily'], 'date')
                    === $expectedDates
                    && $monthly['period']['start_date']
                        === '2028-02-01'
                    && $monthly['period']['end_date']
                        === '2028-02-29'
            );

            $sumFields = [
                'payments_count',
                'payments_amount',
                'cancelled_payments_count',
                'cancelled_payments_amount',
                'review_payments_count',
                'review_payments_amount',
            ];

            foreach ($sumFields as $field) {
                $check(
                    'Jumlah rekap harian sesuai ringkasan: '.$field,
                    (int) collect($monthly['daily'])->sum($field)
                        === $expectedMonthly[$field]
                );
            }

            $check(
                'Tanggal tanpa transaksi tetap memiliki nilai nol',
                collect($monthly['daily'])
                    ->firstWhere('date', '2028-02-15')
                    === [
                        'date' => '2028-02-15',
                        'payments_count' => 0,
                        'payments_amount' => 0,
                        'cancelled_payments_count' => 0,
                        'cancelled_payments_amount' => 0,
                        'review_payments_count' => 0,
                        'review_payments_amount' => 0,
                    ]
            );

            $previousDay = $readReport([
                'type' => 'daily',
                'date' => '2028-01-31',
            ]);

            $followingDay = $readReport([
                'type' => 'daily',
                'date' => '2028-03-01',
            ]);

            $check(
                'Transaksi sebelum dan sesudah bulan masuk periode masing-masing',
                $previousDay['summary']['payments_amount'] === 8000
                    && $previousDay['transactions'][0]['id']
                        === $previousMonth->id
                    && $followingDay['summary']['payments_amount']
                        === 9000
                    && $followingDay['transactions'][0]['id']
                        === $nextMonth->id
            );

            $spoofed = $readReport(
                $dailyQuery,
                $ownerA,
                $shopB
            );

            $check(
                'Konteks dan header gerai lain tetap memakai gerai akun',
                $spoofed['shop']['id'] === $shopA->id
                    && $spoofed['summary'] === $expectedDaily
                    && $spoofed['transactions']
                        === $daily['transactions']
            );

            $otherReport = $readReport(
                $dailyQuery,
                $ownerB,
                $shopA
            );

            $check(
                'Pengelola kedua hanya memperoleh transaksi gerainya',
                $otherReport['shop']['id'] === $shopB->id
                    && $otherReport['summary']['transactions_total'] === 1
                    && $otherReport['summary']['payments_amount']
                        === 999000
                    && $otherReport['transactions'][0]['id']
                        === $otherShopBooking->id
                    && ! in_array(
                        $otherShopBooking->id,
                        $allDailyIds,
                        true
                    )
            );

            $empty = $readReport([
                'type' => 'daily',
                'date' => '2035-01-01',
            ]);

            $check(
                'Periode kosong mengembalikan ringkasan nol',
                $empty['summary']
                    === array_fill_keys(
                        array_keys($expectedDaily),
                        0
                    )
                    && $empty['transactions'] === []
                    && $empty['pagination']['total'] === 0
                    && count($empty['daily']) === 1
            );

            $expectFailure(
                'Menolak tanggal yang tidak ada',
                422,
                fn () => $readReport([
                    'type' => 'daily',
                    'date' => '2028-02-30',
                ])
            );

            $expectFailure(
                'Menolak bulan yang tidak valid',
                422,
                fn () => $readReport([
                    'type' => 'monthly',
                    'month' => '2028-13',
                ])
            );

            $expectFailure(
                'Menolak jenis laporan tidak dikenal',
                422,
                fn () => $readReport([
                    'type' => 'yearly',
                ])
            );

            $expectFailure(
                'Menolak tanggal tambahan pada laporan bulanan',
                422,
                fn () => $readReport([
                    'type' => 'monthly',
                    'month' => '2028-02',
                    'date' => '2028-02-29',
                ])
            );

            $expectFailure(
                'Menolak halaman nol',
                422,
                fn () => $readReport(array_replace(
                    $dailyQuery,
                    ['page' => 0]
                ))
            );

            foreach (['shop_id', 'user_id'] as $field) {
                $expectFailure(
                    'Menolak parameter '.$field,
                    422,
                    fn () => $readReport(array_replace(
                        $dailyQuery,
                        [$field => $shopB->id]
                    ))
                );
            }

            $expectFailure(
                'Menolak laporan untuk pelanggan',
                403,
                fn () => $readReport(
                    $dailyQuery,
                    $customer,
                    $shopA
                )
            );

            $shopA->forceFill([
                'subscription_until' => now()->subDay(),
            ])->save();

            $expectFailure(
                'Menolak laporan saat paket gerai tidak aktif',
                403,
                fn () => $readReport($dailyQuery)
            );

            $check(
                'Pembacaan laporan tidak mengubah data booking',
                $bookingSnapshot() === $before
            );

            $exitCode = self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
        } finally {
            try {
                while (
                    DB::transactionLevel()
                        > $originalTransactionLevel
                ) {
                    DB::rollBack();
                }
            } finally {
                $context->id = $originalShopId;
            }
        }

        $this->table(
            ['Pengujian', 'Hasil'],
            $results
        );

        $this->info(
            'Transaksi dibatalkan. Data sementara pengujian tidak disimpan.'
        );

        if ($exitCode === self::SUCCESS) {
            $this->info(
                'Seluruh pemeriksaan laporan transaksi berhasil.'
            );
        } else {
            $this->error(
                'Pengujian belum selesai atau masih memiliki kegagalan.'
            );
        }

        return $exitCode;
    }
}