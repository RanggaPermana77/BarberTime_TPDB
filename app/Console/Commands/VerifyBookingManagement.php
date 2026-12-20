<?php

namespace App\Console\Commands;

use App\Http\Controllers\BookingVerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ManajemenBookingController;
use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use App\Models\OperationalSchedule;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\ShopContext;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class VerifyBookingManagement extends Command
{
    protected $signature = 'barbertime:verify-booking-management';

    protected $description =
        'Memeriksa perubahan status booking dengan data sementara';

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

        $originalMutableTime = Carbon::getTestNow();
        $originalImmutableTime = CarbonImmutable::getTestNow();
        $originalMailer = Mail::getFacadeRoot();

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
            Mail::fake();

            $fixedNow = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            )->addDay()->setTime(9, 15);

            Carbon::setTestNow($fixedNow);
            CarbonImmutable::setTestNow($fixedNow);

            $day = $fixedNow->startOfDay();
            $date = $day->toDateString();
            $suffix = Str::lower(Str::random(12));

            $shop = Shop::create([
                'name' => 'Gerai Uji Status Booking',
                'slug' => 'booking-status-'.$suffix,
                'address' => 'Data sementara',
                'subscription_until' => now()->addMonth(),
            ]);

            $context->id = (int) $shop->id;

            $owner = User::forceCreate([
                'name' => 'Pengelola Uji Status',
                'email' => 'status-owner-'.$suffix.'@example.test',
                'password' => Hash::make(Str::random(40)),
                'role' => 'admin',
                'shop_id' => $shop->id,
                'is_active' => true,
            ]);

            $customer = User::forceCreate([
                'name' => 'Pelanggan Uji Status',
                'email' => 'status-customer-'.$suffix.'@example.test',
                'password' => Hash::make(Str::random(40)),
                'role' => 'customer',
                'shop_id' => null,
                'is_active' => true,
            ]);

            $service = Service::create([
                'name' => 'Layanan Uji Status',
                'description' => 'Data sementara',
                'price' => 25000,
                'duration' => 30,
                'category' => 'Potong rambut',
                'active' => true,
            ]);

            OperationalSchedule::create([
                'weekday' => $day->isoWeekday(),
                'opens_at' => '09:00',
                'closes_at' => '12:00',
                'capacity' => 1,
                'is_open' => true,
            ]);

            $makeBooking = function (
                string $time,
                array $overrides = []
            ) use (
                $customer,
                $service,
                $date
            ): Booking {
                $startsAt = CarbonImmutable::createFromFormat(
                    '!Y-m-d H:i',
                    $date.' '.$time,
                    SlotAvailabilityService::TIMEZONE
                )->setTimezone(
                    config('app.timezone', 'UTC')
                );

                $booking = Booking::create(array_replace([
                    'user_id' => $customer->id,
                    'service_id' => $service->id,
                    'code' => 'BT-STATUS-'.Str::upper(
                        Str::random(14)
                    ),
                    'booking_date' => $date,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes(30),
                    'service_name' => 'Snapshot Layanan Pengujian',
                    'total' => 25000,
                    'payment_amount' => 25000,
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                    'queue_number' => null,
                    'expires_at' => now()->addMinutes(15),
                    'paid_at' => null,
                    'snap_token' => null,
                    'email_status' => 'pending',
                    'email_sent_at' => null,
                ], $overrides));

                $duration = (int) (
                    (
                        $booking->ends_at->getTimestamp()
                        - $booking->starts_at->getTimestamp()
                    ) / 60
                );

                $booking->details()->create([
                    'service_id' => $service->id,
                    'service_name' => $booking->service_name,
                    'price' => 25000,
                    'duration' => $duration,
                    'quantity' => 1,
                    'subtotal' => 25000,
                ]);

                return $booking;
            };

            $paidData = fn (int $queue): array => [
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'queue_number' => $queue,
                'paid_at' => now()->subMinute(),
                'snap_token' => 'test-'.Str::uuid(),
                'email_status' => 'sent',
                'email_sent_at' => now()->subMinute(),
            ];

            $makeRequest = function (
                User $actor,
                array $body = [],
                string $method = 'GET'
            ) use ($shop): Request {
                $request = Request::create(
                    '/api/owner/bookings',
                    $method,
                    $method === 'GET' ? $body : [],
                    [],
                    [],
                    [
                        'HTTP_ACCEPT' => 'application/json',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                    $method === 'GET'
                        ? null
                        : json_encode($body)
                );

                $request->setUserResolver(
                    fn () => $actor
                );

                $request->attributes->set('shop', $shop);

                return $request;
            };

            $management = app(
                ManajemenBookingController::class
            );

            $availability = app(
                SlotAvailabilityService::class
            );

            $change = function (
                Booking $booking,
                string $target,
                string $expected,
                array $extra = []
            ) use (
                $management,
                $makeRequest,
                $owner
            ): array {
                $request = $makeRequest(
                    $owner,
                    array_replace([
                        'status' => $target,
                        'expected_status' => $expected,
                    ], $extra),
                    'PATCH'
                );

                return $management->updateStatus(
                    $request,
                    (int) $booking->id
                )->getData(true);
            };

            $fresh = fn (Booking $booking): Booking =>
                Booking::withoutGlobalScope('shop')
                    ->findOrFail($booking->id);

            $financialData = fn (Booking $booking): array => [
                'total' => (int) $booking->total,
                'payment_amount' => (int) $booking->payment_amount,
                'payment_status' => $booking->payment_status,
                'queue_number' => $booking->queue_number,
                'paid_at' => $booking->paid_at?->toDateTimeString(),
            ];

            $remainingAt = function (
                string $time
            ) use (
                $availability,
                $shop,
                $service,
                $date
            ): int {
                $result = $availability->calculate(
                    $shop,
                    $service,
                    $date
                );

                $slot = collect($result['slots'])
                    ->firstWhere('time', $time);

                if (! $slot) {
                    throw new RuntimeException(
                        'Slot pengujian '.$time.' tidak ditemukan.'
                    );
                }

                return (int) $slot['remaining'];
            };

            $readDashboard = function () use (
                $makeRequest,
                $owner,
                $date
            ): array {
                return app(DashboardController::class)(
                    $makeRequest(
                        $owner,
                        ['date' => $date]
                    )
                )->getData(true);
            };

            /*
             * Seluruh status pembayaran berasal dari respons
             * tiruan, tanpa koneksi ke Midtrans.
             */
            $midtrans = new class extends MidtransService {
                public function transactionStatus(
                    string $orderId
                ): array {
                    return [
                        'order_id' => $orderId,
                        'gross_amount' => '25000.00',
                        'currency' => 'IDR',
                        'transaction_status' => 'settlement',
                        'fraud_status' => 'accept',
                        'status_code' => '200',
                        'transaction_id' => 'test-'.$orderId,
                    ];
                }
            };

            $verify = function (
                Booking $booking
            ) use (
                $makeRequest,
                $customer,
                $midtrans,
                $availability
            ): array {
                return app(
                    BookingVerificationController::class
                )(
                    $makeRequest($customer, [], 'POST'),
                    (int) $booking->id,
                    $midtrans,
                    $availability
                )->getData(true);
            };

            /*
             * Booking telah dimulai pukul 09.00, dengan akhir
             * jadwal pukul 10.00. Waktu pengujian: 09.15 WIB.
             */
            $primary = $makeBooking(
                '09:00',
                array_replace($paidData(1), [
                    'ends_at' => $day
                        ->setTime(10, 0)
                        ->setTimezone(
                            config('app.timezone', 'UTC')
                        ),
                ])
            );

            $originalFinancial = $financialData(
                $fresh($primary)
            );

            $check(
                'Booking menunggu pelayanan memakai kapasitas',
                $remainingAt('09:30') === 0
            );

            $change($primary, 'in_progress', 'confirmed');

            $check(
                'Pelayanan dapat dimulai setelah jadwal dimulai',
                $fresh($primary)->status === 'in_progress'
            );

            $check(
                'Sedang dilayani tetap memakai kapasitas',
                $remainingAt('09:30') === 0
            );

            $dashboard = $readDashboard();

            $check(
                'Dashboard menghitung pelayanan berjalan dan pembayarannya',
                $dashboard['summary']['bookings_in_progress'] === 1
                    && $dashboard['summary']['queue_total'] === 1
                    && $dashboard['summary']['payments_amount'] === 25000
            );

            $verify($primary);

            $check(
                'Verifikasi ulang mempertahankan sedang dilayani',
                $fresh($primary)->status === 'in_progress'
                    && $financialData($fresh($primary))
                        === $originalFinancial
            );

            $change($primary, 'confirmed', 'in_progress');

            $check(
                'Pelayanan dapat dikembalikan ke menunggu',
                $fresh($primary)->status === 'confirmed'
                    && $financialData($fresh($primary))
                        === $originalFinancial
            );

            $change($primary, 'in_progress', 'confirmed');

            $expectFailure(
                'Menolak perubahan dari status yang sudah tidak sesuai',
                409,
                fn () => $change(
                    $primary,
                    'cancelled',
                    'confirmed'
                )
            );

            $check(
                'Konflik tidak membatalkan pelayanan',
                $fresh($primary)->status === 'in_progress'
            );

            $change($primary, 'completed', 'in_progress');

            $check(
                'Pelayanan selesai mempertahankan pembayaran dan antrean',
                $fresh($primary)->status === 'completed'
                    && $financialData($fresh($primary))
                        === $originalFinancial
            );

            $check(
                'Pelayanan selesai melepaskan sisa kapasitas interval',
                $remainingAt('09:30') === 1
            );

            $dashboard = $readDashboard();

            $check(
                'Dashboard mengeluarkan selesai dari antrean aktif',
                $dashboard['summary']['bookings_completed'] === 1
                    && $dashboard['summary']['bookings_in_progress'] === 0
                    && $dashboard['summary']['queue_total'] === 0
                    && $dashboard['summary']['payments_amount'] === 25000
            );

            $verify($primary);

            $check(
                'Verifikasi ulang mempertahankan status selesai',
                $fresh($primary)->status === 'completed'
                    && $financialData($fresh($primary))
                        === $originalFinancial
            );

            $repeated = $change(
                $primary,
                'completed',
                'completed'
            );

            $check(
                'Permintaan selesai berulang tidak mengubah transaksi',
                $repeated['reused'] === true
                    && $financialData($fresh($primary))
                        === $originalFinancial
            );

            $expectFailure(
                'Menolak memulai kembali booking selesai',
                409,
                fn () => $change(
                    $primary,
                    'in_progress',
                    'completed'
                )
            );

            /*
             * Booking masa depan belum boleh dilayani.
             */
            $future = $makeBooking(
                '10:30',
                $paidData(2)
            );

            $expectFailure(
                'Menolak mulai pelayanan sebelum jadwal',
                409,
                fn () => $change(
                    $future,
                    'in_progress',
                    'confirmed'
                )
            );

            /*
             * Pembatalan tanpa pembayaran.
             */
            $unpaid = $makeBooking('10:00');

            $check(
                'Pending belum kedaluwarsa menahan kapasitas',
                $remainingAt('10:00') === 0
            );

            $expectFailure(
                'Menolak pelayanan untuk booking belum lunas',
                409,
                fn () => $change(
                    $unpaid,
                    'in_progress',
                    'pending'
                )
            );

            $change($unpaid, 'cancelled', 'pending');

            $check(
                'Pembatalan unpaid melepas kapasitas tanpa antrean',
                $fresh($unpaid)->status === 'cancelled'
                    && $fresh($unpaid)->payment_status === 'unpaid'
                    && $fresh($unpaid)->queue_number === null
                    && $remainingAt('10:00') === 1
            );

            /*
             * Pembatalan setelah pembayaran tervalidasi.
             */
            $paidCancellation = $makeBooking(
                '11:00',
                $paidData(3)
            );

            $paidFinancial = $financialData(
                $fresh($paidCancellation)
            );

            $change(
                $paidCancellation,
                'cancelled',
                'confirmed'
            );

            $check(
                'Pembatalan paid mempertahankan catatan pembayaran',
                $fresh($paidCancellation)->status === 'cancelled'
                    && $financialData($fresh($paidCancellation))
                        === $paidFinancial
                    && $remainingAt('11:00') === 1
            );

            $verify($paidCancellation);

            $check(
                'Verifikasi tidak mengaktifkan kembali paid yang dibatalkan',
                $fresh($paidCancellation)->status === 'cancelled'
                    && $financialData($fresh($paidCancellation))
                        === $paidFinancial
            );

            /*
             * Booking pembayaran bermasalah tidak dapat
             * langsung dikonfirmasi oleh pengelola.
             */
            $review = $makeBooking(
                '11:30',
                array_replace($paidData(4), [
                    'status' => 'payment_review',
                    'queue_number' => null,
                    'email_status' => 'pending',
                    'email_sent_at' => null,
                ])
            );

            $expectFailure(
                'Menolak konfirmasi manual booking peninjauan',
                409,
                fn () => $change(
                    $review,
                    'confirmed',
                    'payment_review'
                )
            );

            $change(
                $review,
                'cancelled',
                'payment_review'
            );

            $verify($review);

            $check(
                'Pembatalan peninjauan tetap batal setelah verifikasi ulang',
                $fresh($review)->status === 'cancelled'
                    && $fresh($review)->payment_status === 'paid'
                    && $fresh($review)->queue_number === null
            );

            /*
             * Validasi parameter yang ditentukan sistem.
             */
            $expectFailure(
                'Menolak perubahan nomor antrean dari formulir',
                422,
                fn () => $change(
                    $future,
                    'in_progress',
                    'confirmed',
                    ['queue_number' => 999]
                )
            );

            $check(
                'Penolakan parameter mempertahankan antrean semula',
                (int) $fresh($future)->queue_number === 2
                    && $fresh($future)->status === 'confirmed'
            );

            $expectFailure(
                'Menolak status tidak dikenal',
                422,
                fn () => $change(
                    $future,
                    'status-sembarang',
                    'confirmed'
                )
            );

            $expired = $makeBooking(
                '10:00',
                [
                    'expires_at' => now()->subMinute(),
                ]
            );

            $expectFailure(
                'Menolak pembatalan pending yang sudah kedaluwarsa',
                409,
                fn () => $change(
                    $expired,
                    'cancelled',
                    'pending'
                )
            );

            $check(
                'Pengujian tidak mengirim email baru',
                Mail::sent(
                    BookingConfirmationMail::class
                )->count() === 0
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

                Carbon::setTestNow($originalMutableTime);
                CarbonImmutable::setTestNow(
                    $originalImmutableTime
                );

                Mail::swap($originalMailer);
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
                'Seluruh pemeriksaan manajemen booking berhasil.'
            );
        } else {
            $this->error(
                'Pengujian belum selesai atau masih memiliki kegagalan.'
            );
        }

        return $exitCode;
    }
}