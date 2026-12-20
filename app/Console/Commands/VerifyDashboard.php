<?php

namespace App\Console\Commands;

use App\Http\Controllers\DashboardController;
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
use RuntimeException;
use Throwable;

class VerifyDashboard extends Command
{
    protected $signature = 'barbertime:verify-dashboard';

    protected $description =
        'Memeriksa perhitungan dashboard menggunakan data sementara';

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

        try {
            DB::beginTransaction();

            $suffix = Str::lower(Str::random(12));

            $firstShop = Shop::create([
                'name' => 'Gerai Uji Dashboard A',
                'slug' => 'dashboard-a-'.$suffix,
                'address' => 'Data sementara',
                'subscription_until' => now()->addMonth(),
            ]);

            $secondShop = Shop::create([
                'name' => 'Gerai Uji Dashboard B',
                'slug' => 'dashboard-b-'.$suffix,
                'address' => 'Data sementara',
                'subscription_until' => now()->addMonth(),
            ]);

            $owner = User::forceCreate([
                'name' => 'Pengelola Uji Dashboard',
                'email' => 'dashboard-owner-'.$suffix.'@example.test',
                'password' => Hash::make(Str::random(40)),
                'role' => 'admin',
                'shop_id' => $firstShop->id,
                'is_active' => true,
            ]);

            $customer = User::forceCreate([
                'name' => 'Pelanggan Uji Dashboard',
                'email' => 'dashboard-customer-'.$suffix.'@example.test',
                'password' => Hash::make(Str::random(40)),
                'role' => 'customer',
                'shop_id' => null,
                'is_active' => true,
            ]);

            $makeService = function (
                Shop $shop
            ) use ($context): Service {
                $context->id = (int) $shop->id;

                return Service::create([
                    'name' => 'Layanan Uji Dashboard',
                    'description' => 'Data sementara',
                    'price' => 25000,
                    'duration' => 30,
                    'category' => 'Potong rambut',
                    'active' => true,
                ]);
            };

            $firstService = $makeService($firstShop);
            $secondService = $makeService($secondShop);

            $day = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            )->startOfDay();

            $date = $day->toDateString();
            $databaseTimezone = config('app.timezone', 'UTC');

            $forDatabase = fn (
                CarbonImmutable $value
            ): CarbonImmutable => $value->setTimezone(
                $databaseTimezone
            );

            $makeBooking = function (
                Shop $shop,
                Service $service,
                int $index,
                array $overrides = []
            ) use (
                $context,
                $customer,
                $day,
                $date,
                $databaseTimezone
            ): Booking {
                $context->id = (int) $shop->id;

                $startsAt = $day
                    ->setTime(9, 0)
                    ->addMinutes($index * 15)
                    ->setTimezone($databaseTimezone);

                $booking = Booking::create(array_replace([
                    'user_id' => $customer->id,
                    'service_id' => $service->id,
                    'code' => 'BT-DASH-'.Str::upper(
                        Str::random(16)
                    ),
                    'booking_date' => $date,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes(30),
                    'service_name' => 'Snapshot Dashboard '.$index,
                    'total' => 25000,
                    'payment_amount' => 25000,
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                    'queue_number' => null,
                    'expires_at' => now()->addHour(),
                    'paid_at' => null,
                    'snap_token' => null,
                    'email_status' => 'pending',
                    'email_sent_at' => null,
                ], $overrides));

                $booking->details()->create([
                    'service_id' => $service->id,
                    'service_name' => $booking->service_name,
                    'price' => (int) $booking->total,
                    'duration' => 30,
                    'quantity' => 1,
                    'subtotal' => (int) $booking->total,
                ]);

                return $booking;
            };

            // 1. Pending yang masih menahan kapasitas.
            $makeBooking($firstShop, $firstService, 0);

            // 2. Pending yang sudah melewati batas pembayaran.
            $stalePending = $makeBooking(
                $firstShop,
                $firstService,
                1,
                [
                    'expires_at' => now()->subMinute(),
                ]
            );

            // 3. Status expired yang sudah tersimpan.
            $makeBooking(
                $firstShop,
                $firstService,
                2,
                [
                    'status' => 'expired',
                    'payment_status' => 'expired',
                    'expires_at' => now()->subMinute(),
                ]
            );

            // 4. Pembayaran pada booking dibatalkan tidak dihitung.
            $makeBooking(
                $firstShop,
                $firstService,
                3,
                [
                    'status' => 'cancelled',
                    'payment_status' => 'paid',
                    'paid_at' => $forDatabase(
                        $day->setTime(10, 0)
                    ),
                ]
            );

            // 5. Pembayaran dalam peninjauan tidak dihitung.
            $makeBooking(
                $firstShop,
                $firstService,
                4,
                [
                    'status' => 'payment_review',
                    'payment_status' => 'paid',
                    'paid_at' => $forDatabase(
                        $day->setTime(10, 30)
                    ),
                ]
            );

            // 6. Tepat pukul 00.00 WIB: termasuk tanggal pilihan.
            $startBoundary = $makeBooking(
                $firstShop,
                $firstService,
                5,
                [
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'queue_number' => 1,
                    'paid_at' => $forDatabase($day),
                ]
            );

            // 7. Satu detik sebelum tanggal pilihan: tidak termasuk.
            $makeBooking(
                $firstShop,
                $firstService,
                6,
                [
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'queue_number' => 2,
                    'paid_at' => $forDatabase(
                        $day->subSecond()
                    ),
                ]
            );

            // 8. Tepat awal hari berikutnya: tidak termasuk.
            $makeBooking(
                $firstShop,
                $firstService,
                7,
                [
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'queue_number' => 3,
                    'paid_at' => $forDatabase(
                        $day->addDay()
                    ),
                ]
            );

            /*
             * Kunjungan besok, pembayaran pada detik terakhir
             * tanggal pilihan: termasuk pembayaran hari ini,
             * tetapi bukan booking kunjungan hari ini.
             */
            $futureStart = $forDatabase(
                $day->addDay()->setTime(9, 0)
            );

            $endBoundary = $makeBooking(
                $firstShop,
                $firstService,
                8,
                [
                    'booking_date' => $day
                        ->addDay()
                        ->toDateString(),
                    'starts_at' => $futureStart,
                    'ends_at' => $futureStart->addMinutes(30),
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'queue_number' => 1,
                    'total' => 35000,
                    'payment_amount' => 35000,
                    'paid_at' => $forDatabase(
                        $day->addDay()->subSecond()
                    ),
                ]
            );

            // Data gerai lain harus diabaikan.
            $foreignBooking = $makeBooking(
                $secondShop,
                $secondService,
                0,
                [
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'queue_number' => 1,
                    'total' => 999000,
                    'payment_amount' => 999000,
                    'paid_at' => $forDatabase(
                        $day->setTime(12, 0)
                    ),
                ]
            );

            $controller = app(DashboardController::class);

            $readDashboard = function (
                string $selectedDate,
                Shop $requestShop
            ) use (
                $context,
                $owner,
                $controller
            ): array {
                $context->id = (int) $requestShop->id;

                $request = Request::create(
                    '/api/owner/dashboard',
                    'GET',
                    ['date' => $selectedDate]
                );

                $request->headers->set(
                    'Accept',
                    'application/json'
                );

                $request->headers->set(
                    'X-BarberTime-Shop',
                    $requestShop->slug
                );

                $request->setUserResolver(
                    fn () => $owner
                );

                $request->attributes->set(
                    'shop',
                    $requestShop
                );

                $response = $controller($request);

                if ($response->getStatusCode() !== 200) {
                    throw new RuntimeException(
                        'Dashboard tidak menghasilkan HTTP 200.'
                    );
                }

                return $response->getData(true);
            };

            $dashboard = $readDashboard(
                $date,
                $firstShop
            );

            $summary = $dashboard['summary'];

            $check(
                'Gerai dashboard mengikuti akun pengelola',
                (int) $dashboard['shop']['id']
                    === (int) $firstShop->id
            );

            $check(
                'Periode dashboard memakai tanggal dan timezone WIB',
                $dashboard['period']['date'] === $date
                    && $dashboard['period']['timezone']
                        === 'Asia/Jakarta'
            );

            $check(
                'Jumlah booking memakai tanggal kunjungan',
                $summary['bookings_total'] === 8
            );

            $check(
                'Pending aktif dan kedaluwarsa dihitung terpisah',
                $summary['bookings_pending'] === 1
                    && $summary['bookings_expired'] === 2
            );

            $check(
                'Status booking dihitung sesuai data',
                $summary['bookings_confirmed'] === 3
                    && $summary['bookings_completed'] === 0
                    && $summary['bookings_cancelled'] === 1
                    && $summary['bookings_review'] === 1
            );

            $check(
                'Antrean hanya mengambil confirmed dan paid',
                $summary['queue_total'] === 3
                    && count($dashboard['queue']) === 3
            );

            $check(
                'Nominal pembayaran sesuai periode verifikasi',
                $summary['payments_count'] === 2
                    && $summary['payments_amount'] === 60000
            );

            $paymentIds = array_map(
                'intval',
                array_column(
                    $dashboard['latest_payments'],
                    'id'
                )
            );

            $expectedPaymentIds = [
                (int) $startBoundary->id,
                (int) $endBoundary->id,
            ];

            sort($paymentIds);
            sort($expectedPaymentIds);

            $check(
                'Batas awal termasuk dan batas akhir hari berikutnya dikecualikan',
                $paymentIds === $expectedPaymentIds
            );

            $visitIds = array_map(
                'intval',
                array_column(
                    $dashboard['latest_bookings'],
                    'id'
                )
            );

            $check(
                'Pembayaran kunjungan besok tidak menambah booking hari ini',
                ! in_array(
                    (int) $endBoundary->id,
                    $visitIds,
                    true
                )
                    && in_array(
                        (int) $endBoundary->id,
                        $paymentIds,
                        true
                    )
            );

            $allRows = array_merge(
                $dashboard['latest_bookings'],
                $dashboard['queue'],
                $dashboard['latest_payments']
            );

            $allIds = array_map(
                'intval',
                array_column($allRows, 'id')
            );

            $check(
                'Booking gerai lain tidak masuk daftar dashboard',
                ! in_array(
                    (int) $foreignBooking->id,
                    $allIds,
                    true
                )
            );

            $otherContext = $readDashboard(
                $date,
                $secondShop
            );

            $check(
                'Header dan konteks gerai lain tidak mengganti ringkasan',
                (int) $otherContext['shop']['id']
                    === (int) $firstShop->id
                    && $otherContext['summary'] === $summary
            );

            $staleRow = collect(
                $dashboard['latest_bookings']
            )->firstWhere('id', $stalePending->id);

            $check(
                'Pending lewat batas tampil kedaluwarsa',
                $staleRow !== null
                    && $staleRow['display_status'] === 'expired'
            );

            $storedPending = Booking::withoutGlobalScope('shop')
                ->findOrFail($stalePending->id);

            $check(
                'Pembacaan dashboard tidak mengubah status database',
                $storedPending->status === 'pending'
                    && $storedPending->payment_status === 'unpaid'
            );

            $empty = $readDashboard(
                $day->addDays(10)->toDateString(),
                $firstShop
            );

            $check(
                'Tanggal tanpa data menghasilkan nol dan daftar kosong',
                array_sum($empty['summary']) === 0
                    && $empty['latest_bookings'] === []
                    && $empty['queue'] === []
                    && $empty['latest_payments'] === []
            );

            /*
             * Tambahan data untuk membuktikan batas daftar
             * tidak mengurangi hasil agregat ringkasan.
             */
            for ($index = 0; $index < 11; $index++) {
                $makeBooking(
                    $firstShop,
                    $firstService,
                    10 + $index,
                    [
                        'status' => 'confirmed',
                        'payment_status' => 'paid',
                        'queue_number' => 10 + $index,
                        'paid_at' => $forDatabase(
                            $day->setTime(12, 0)
                                ->addSeconds($index)
                        ),
                    ]
                );
            }

            $limited = $readDashboard(
                $date,
                $firstShop
            );

            $check(
                'Ketiga daftar dibatasi maksimal sepuluh baris',
                $limited['list_limit'] === 10
                    && count($limited['latest_bookings']) === 10
                    && count($limited['queue']) === 10
                    && count($limited['latest_payments']) === 10
            );

            $check(
                'Ringkasan tetap menghitung seluruh data di luar batas daftar',
                $limited['summary']['bookings_total'] === 19
                    && $limited['summary']['queue_total'] === 14
                    && $limited['summary']['payments_count'] === 13
                    && $limited['summary']['payments_amount'] === 335000
            );

            $internalFieldsHidden = true;

            foreach (array_merge(
                $limited['latest_bookings'],
                $limited['queue'],
                $limited['latest_payments']
            ) as $row) {
                if (
                    array_key_exists('snap_token', $row)
                    || array_key_exists('user_id', $row)
                ) {
                    $internalFieldsHidden = false;
                }
            }

            $check(
                'Daftar tidak memuat token Snap atau user_id',
                $internalFieldsHidden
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
                'Seluruh pemeriksaan dashboard berhasil.'
            );
        } else {
            $this->error(
                'Pengujian belum selesai atau masih memiliki kegagalan.'
            );
        }

        return $exitCode;
    }
}