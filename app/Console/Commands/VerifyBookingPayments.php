<?php

namespace App\Console\Commands;

use App\Http\Controllers\BookingPaymentController;
use App\Http\Controllers\BookingVerificationController;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class VerifyBookingPayments extends Command
{
    protected $signature = 'barbertime:verify-booking-payments';

    protected $description =
        'Memeriksa pembayaran dan nomor antrean dengan respons Midtrans tiruan';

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

        $originalConfig = [
            'barbertime.payment_driver' =>
                config('barbertime.payment_driver'),

            'barbertime.midtrans_snap_url' =>
                config('barbertime.midtrans_snap_url'),
        ];

        $results = [];
        $exitCode = self::FAILURE;

        /*
         * Semua akses Midtrans diganti dengan metode tiruan.
         * Tidak ada permintaan HTTP ke Midtrans.
         */
        $midtrans = new class extends MidtransService {
            public array $createdPayloads = [];

            public array $remote = [];

            public function createTransaction(array $payload): array
            {
                $this->createdPayloads[] = $payload;

                $token = 'test-'.Str::uuid();

                return [
                    'token' => $token,
                    'redirect_url' =>
                        'https://app.sandbox.midtrans.com/snap/v2/vtweb/'
                        .$token,
                ];
            }

            public function transactionStatus(string $orderId): array
            {
                if ($this->remote === []) {
                    throw new RuntimeException(
                        'Respons Midtrans tiruan belum disiapkan.'
                    );
                }

                return $this->remote;
            }
        };

        $check = function (
            string $name,
            bool $passed,
            string $detail = ''
        ) use (&$results): void {
            $results[] = [
                $name,
                $passed ? 'LULUS' : 'GAGAL',
                $detail,
            ];

            if (! $passed) {
                throw new RuntimeException(
                    'Pengujian gagal: '.$name
                );
            }
        };

        $expectConflict = function (
            string $name,
            callable $action
        ) use ($check): void {
            try {
                $action();
            } catch (HttpExceptionInterface $exception) {
                $check(
                    $name,
                    $exception->getStatusCode() === 409,
                    'HTTP '.$exception->getStatusCode()
                );

                return;
            }

            $check(
                $name,
                false,
                'Permintaan seharusnya ditolak dengan HTTP 409.'
            );
        };

        try {
            DB::beginTransaction();

            config([
                'barbertime.payment_driver' => 'midtrans',

                'barbertime.midtrans_snap_url' =>
                    'https://app.sandbox.midtrans.com/snap/v1/transactions',
            ]);

            $user = User::where('role', 'customer')
                ->orderBy('id')
                ->first();

            if (! $user) {
                throw new RuntimeException(
                    'Siapkan minimal satu akun pelanggan sebelum pengujian.'
                );
            }

            $shop = Shop::create([
                'name' => 'Gerai Uji Pembayaran',
                'slug' => 'uji-payment-'.Str::lower(Str::random(12)),
                'address' => 'Data sementara pengujian pembayaran',
                'subscription_until' => now()->addMonth(),
            ]);

            $context->id = (int) $shop->id;

            $check(
                'Gerai sementara memiliki paket aktif',
                $shop->active()
            );

            $service = Service::create([
                'name' => 'Potong Rambut Pengujian',
                'description' => 'Layanan sementara',
                'price' => 25000,
                'duration' => 30,
                'category' => 'Potong rambut',
                'active' => true,
                'is_sample' => false,
            ]);

            $day = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            )->addDay()->startOfDay();

            $date = $day->toDateString();

            OperationalSchedule::create([
                'weekday' => $day->isoWeekday(),
                'opens_at' => '09:00',
                'closes_at' => '18:00',
                'capacity' => 1,
                'is_open' => true,
            ]);

            $paymentController = app(
                BookingPaymentController::class
            );

            $verificationController = app(
                BookingVerificationController::class
            );

            $availability = app(
                SlotAvailabilityService::class
            );

            $makeRequest = function () use (
                $user,
                $shop
            ): Request {
                $request = Request::create(
                    '/api/bookings/testing',
                    'POST',
                    [],
                    [],
                    [],
                    [
                        'HTTP_ACCEPT' => 'application/json',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                    '{}'
                );

                $request->setUserResolver(
                    fn () => $user
                );

                $request->attributes->set('shop', $shop);

                return $request;
            };

            $makeBooking = function (
                string $time,
                bool $expired = false
            ) use (
                $user,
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

                $booking = Booking::create([
                    'user_id' => $user->id,
                    'service_id' => $service->id,
                    'code' => 'BT-TEST-'.Str::upper(Str::random(16)),
                    'booking_date' => $date,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes(30),
                    'service_name' => $service->name,
                    'total' => 25000,
                    'payment_amount' => 25000,
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                    'queue_number' => null,
                    'expires_at' => $expired
                        ? now()->subMinute()
                        : now()->addMinutes(15),
                    'paid_at' => null,
                    'snap_token' => null,
                    'email_status' => 'pending',
                    'email_sent_at' => null,
                ]);

                $booking->details()->create([
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'price' => 25000,
                    'duration' => 30,
                    'quantity' => 1,
                    'subtotal' => 25000,
                ]);

                return $booking;
            };

            $pay = function (Booking $booking) use (
                $paymentController,
                $makeRequest,
                $midtrans
            ) {
                return $paymentController(
                    $makeRequest(),
                    (int) $booking->id,
                    $midtrans
                );
            };

            $verify = function (
                Booking $booking,
                array $overrides = []
            ) use (
                $verificationController,
                $makeRequest,
                $midtrans,
                $availability
            ) {
                $midtrans->remote = array_replace([
                    'order_id' => $booking->code,
                    'gross_amount' => '25000.00',
                    'currency' => 'IDR',
                    'transaction_status' => 'settlement',
                    'fraud_status' => 'accept',
                    'status_code' => '200',
                    'transaction_id' => 'test-'.$booking->id,
                ], $overrides);

                return $verificationController(
                    $makeRequest(),
                    (int) $booking->id,
                    $midtrans,
                    $availability
                );
            };

            /*
             * Pembuatan dan penggunaan ulang transaksi Snap.
             */
            $first = $makeBooking('09:00');
            $originalDeadline = $first->expires_at->toDateTimeString();

            $response = $pay($first);
            $first = $first->fresh();

            $check(
                'Membuat transaksi pembayaran',
                $response->getStatusCode() === 201
                    && filled($first->snap_token)
                    && $first->payment_status === 'unpaid'
                    && $first->queue_number === null
            );

            $payload = $midtrans->createdPayloads[0];

            $check(
                'Nominal dan rincian Snap berasal dari snapshot booking',
                $payload['transaction_details']['order_id']
                    === $first->code
                    && $payload['transaction_details']['gross_amount']
                        === 25000
                    && $payload['item_details'][0]['price'] === 25000
                    && $payload['item_details'][0]['quantity'] === 1
            );

            $expectedExpiryStart = $first->expires_at
                ->copy()
                ->subMinutes(15)
                ->setTimezone(SlotAvailabilityService::TIMEZONE)
                ->format('Y-m-d H:i:s O');

            $check(
                'Batas Snap mengikuti batas pembayaran booking',
                $payload['expiry']['start_time']
                    === $expectedExpiryStart
                    && $payload['expiry']['unit'] === 'minutes'
                    && $payload['expiry']['duration'] === 15
            );

            $response = $pay($first);

            $check(
                'Membuka ulang pembayaran memakai transaksi yang sama',
                $response->getStatusCode() === 200
                    && $response->getData(true)['reused'] === true
                    && count($midtrans->createdPayloads) === 1
                    && $first->fresh()->expires_at->toDateTimeString()
                        === $originalDeadline
                    && $first->paymentEvents()
                        ->where('status', 'snap_created')
                        ->count() === 1
            );

            /*
             * Respons belum lunas dan respons tidak sesuai.
             */
            $verify($first, [
                'transaction_status' => 'pending',
                'status_code' => '201',
            ]);

            $current = $first->fresh();

            $check(
                'Pembayaran pending tidak menerbitkan nomor antrean',
                $current->status === 'pending'
                    && $current->payment_status === 'pending'
                    && $current->queue_number === null
                    && $current->paid_at === null
                    && $current->expires_at->toDateTimeString()
                        === $originalDeadline
            );

            $expectConflict(
                'Menolak nominal pembayaran yang tidak sesuai',
                fn () => $verify($first, [
                    'gross_amount' => '24000.00',
                ])
            );

            $expectConflict(
                'Menolak kode transaksi yang tidak sesuai',
                fn () => $verify($first, [
                    'order_id' => 'BUKAN-KODE-BOOKING',
                ])
            );

            $expectConflict(
                'Menolak mata uang yang tidak sesuai',
                fn () => $verify($first, [
                    'currency' => 'USD',
                ])
            );

            $expectConflict(
                'Menolak bukti keberhasilan yang belum lengkap',
                fn () => $verify($first, [
                    'transaction_id' => '',
                ])
            );

            $current = $first->fresh();

            $check(
                'Respons tidak sesuai tidak mengubah booking menjadi lunas',
                $current->status === 'pending'
                    && $current->payment_status === 'pending'
                    && $current->queue_number === null
                    && $current->paid_at === null
                    && ! $current->paymentEvents()
                        ->where('status', 'settlement')
                        ->exists()
            );

            $verify($first, [
                'transaction_status' => 'deny',
                'status_code' => '202',
            ]);

            $current = $first->fresh();

            $check(
                'Percobaan ditolak tidak menerbitkan nomor antrean',
                $current->status === 'pending'
                    && $current->payment_status === 'pending'
                    && $current->queue_number === null
                    && $current->expires_at->toDateTimeString()
                        === $originalDeadline
            );

            /*
             * Pembayaran berhasil dan nomor antrean.
             */
            $response = $verify($first);
            $current = $first->fresh();

            $check(
                'Pembayaran lunas menerbitkan nomor antrean pertama',
                $response->getData(true)['applied'] === true
                    && $current->status === 'confirmed'
                    && $current->payment_status === 'paid'
                    && (int) $current->queue_number === 1
                    && $current->paid_at !== null
            );

            $paidAt = $current->paid_at->toDateTimeString();
            $eventCount = $current->paymentEvents()->count();

            $response = $verify($first);
            $current = $first->fresh();

            $check(
                'Verifikasi berulang tidak menggandakan antrean atau event',
                $response->getData(true)['applied'] === false
                    && (int) $current->queue_number === 1
                    && $current->paid_at->toDateTimeString() === $paidAt
                    && $current->paymentEvents()->count() === $eventCount
            );

            $second = $makeBooking('09:30');
            $pay($second);
            $verify($second);

            $current = $second->fresh();

            $check(
                'Booking lunas berikutnya mendapat nomor antrean berbeda',
                $current->status === 'confirmed'
                    && $current->payment_status === 'paid'
                    && (int) $current->queue_number === 2
            );

            $verify($first, [
                'transaction_status' => 'pending',
                'status_code' => '201',
            ]);

            $current = $first->fresh();

            $check(
                'Respons pending tidak menurunkan booking yang sudah lunas',
                $current->status === 'confirmed'
                    && $current->payment_status === 'paid'
                    && (int) $current->queue_number === 1
                    && $current->paid_at->toDateTimeString() === $paidAt
            );

            /*
             * Pembayaran terlambat saat kapasitas sudah terisi.
             */
            $late = $makeBooking('10:00', true);

            $late->forceFill([
                'snap_token' => 'test-late-'.$late->id,
            ])->save();

            $replacement = $makeBooking('10:00');

            $check(
                'Booking pengganti mengisi kapasitas yang dilepas',
                $availability->remainingForBooking(
                    $late->fresh()
                ) === 0
            );

            $response = $verify($late);
            $current = $late->fresh();

            $check(
                'Pembayaran terlambat saat penuh masuk peninjauan',
                $response->getData(true)['requires_review'] === true
                    && $current->status === 'payment_review'
                    && $current->payment_status === 'paid'
                    && $current->paid_at !== null
                    && $current->queue_number === null
            );

            $check(
                'Booking pengganti tidak berubah oleh pembayaran terlambat',
                $replacement->fresh()->status === 'pending'
                    && $replacement->fresh()->payment_status === 'unpaid'
                    && $replacement->fresh()->queue_number === null
            );

            $reviewEventCount = $current->paymentEvents()->count();

            $verify($late);
            $current = $late->fresh();

            $check(
                'Pemeriksaan ulang peninjauan tidak menerbitkan antrean',
                $current->status === 'payment_review'
                    && $current->queue_number === null
                    && $current->paymentEvents()->count()
                        === $reviewEventCount
            );

            /*
             * Pembayaran terlambat dengan kapasitas masih tersedia.
             * Status lokal masih pending, belum ditandai expired
             * oleh respons Midtrans.
             */
            $lateAvailable = $makeBooking('11:00', true);

            $lateAvailable->forceFill([
                'snap_token' =>
                    'test-late-free-'.$lateAvailable->id,
            ])->save();

            $verify($lateAvailable);
            $current = $lateAvailable->fresh();

            $check(
                'Pembayaran terlambat dikonfirmasi jika kapasitas masih tersedia',
                $current->status === 'confirmed'
                    && $current->payment_status === 'paid'
                    && (int) $current->queue_number === 3
            );

            /*
             * Booking kedaluwarsa dan dibatalkan.
             */
            $expired = $makeBooking('12:00', true);

            $expired->forceFill([
                'snap_token' => 'test-expired-'.$expired->id,
            ])->save();

            $requestCount = count($midtrans->createdPayloads);

            $expectConflict(
                'Booking melewati batas waktu tidak bisa membuka pembayaran',
                fn () => $pay($expired)
            );

            $check(
                'Penolakan booking kedaluwarsa tidak membuat transaksi Snap',
                count($midtrans->createdPayloads) === $requestCount
            );

            $verify($expired, [
                'transaction_status' => 'expire',
                'status_code' => '407',
            ]);

            $current = $expired->fresh();

            $check(
                'Status expire tidak menerbitkan nomor antrean',
                $current->status === 'expired'
                    && $current->payment_status === 'expired'
                    && $current->queue_number === null
                    && $current->paid_at === null
            );

            $cancelled = $makeBooking('13:00');
            $pay($cancelled);

            $verify($cancelled, [
                'transaction_status' => 'cancel',
                'status_code' => '202',
            ]);

            $current = $cancelled->fresh();

            $check(
                'Status cancel tidak menerbitkan nomor antrean',
                $current->status === 'cancelled'
                    && $current->payment_status === 'cancelled'
                    && $current->queue_number === null
                    && $current->paid_at === null
            );

            /*
             * Perubahan status setelah pembayaran pernah lunas.
             */
            $verify($second, [
                'transaction_status' => 'deny',
                'status_code' => '202',
            ]);

            $current = $second->fresh();

            $check(
                'Perubahan pembayaran lunas masuk peninjauan pengelola',
                $current->status === 'payment_review'
                    && $current->payment_status === 'review'
                    && (int) $current->queue_number === 2
                    && $current->paid_at !== null
            );

            $check(
                'Booking lunas lain tetap tidak berubah',
                $first->fresh()->status === 'confirmed'
                    && $first->fresh()->payment_status === 'paid'
                    && (int) $first->fresh()->queue_number === 1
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
                config($originalConfig);
            }
        }

        $this->table(
            ['Pengujian', 'Hasil', 'Keterangan'],
            $results
        );

        $this->info(
            'Transaksi dibatalkan. Data sementara pengujian tidak disimpan.'
        );

        if ($exitCode === self::SUCCESS) {
            $this->info(
                'Seluruh pemeriksaan pembayaran booking berhasil.'
            );
        } else {
            $this->error(
                'Pengujian belum selesai atau masih memiliki kegagalan.'
            );
        }

        return $exitCode;
    }
}