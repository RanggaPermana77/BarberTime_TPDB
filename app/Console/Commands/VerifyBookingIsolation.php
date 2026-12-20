<?php

namespace App\Console\Commands;

use App\Http\Controllers\ManajemenBookingController;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopContext;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class VerifyBookingIsolation extends Command
{
    protected $signature = 'barbertime:verify-booking-isolation';

    protected $description =
        'Memeriksa pemisahan booking antar gerai dengan data sementara';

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
            callable $action,
            ?string $field = null
        ) use ($check): void {
            $actual = null;
            $fieldMatches = $field === null;

            try {
                $action();
            } catch (ModelNotFoundException $exception) {
                $actual = 404;
            } catch (ValidationException $exception) {
                $actual = $exception->status;

                if ($field !== null) {
                    $fieldMatches = array_key_exists(
                        $field,
                        $exception->errors()
                    );
                }
            } catch (HttpExceptionInterface $exception) {
                $actual = $exception->getStatusCode();
            }

            $check(
                $name.' (HTTP '.$expected.')',
                $actual === $expected && $fieldMatches
            );
        };

        try {
            DB::beginTransaction();

            $suffix = Str::lower(Str::random(12));

            $customer = User::forceCreate([
                'name' => 'Pelanggan Uji Pemisahan Booking',
                'email' => 'isolation-customer-'.$suffix.'@example.test',
                'password' => Hash::make(Str::random(40)),
                'role' => 'customer',
                'shop_id' => null,
                'is_active' => true,
            ]);

            $day = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            )->addDay()->startOfDay();

            $date = $day->toDateString();

            $startsAt = $day
                ->setTime(9, 0)
                ->setTimezone(
                    config('app.timezone', 'UTC')
                );

            $fixtures = [];

            foreach (['a', 'b'] as $key) {
                $shop = Shop::create([
                    'name' => 'Gerai Uji Pemisahan '.strtoupper($key),
                    'slug' => 'isolation-'.$key.'-'.$suffix,
                    'address' => 'Data sementara',
                    'subscription_until' => now()->addMonth(),
                ]);

                $context->id = (int) $shop->id;

                $owner = User::forceCreate([
                    'name' => 'Pengelola Uji '.strtoupper($key),
                    'email' => 'isolation-owner-'.$key.'-'
                        .$suffix.'@example.test',
                    'password' => Hash::make(Str::random(40)),
                    'role' => 'admin',
                    'shop_id' => $shop->id,
                    'is_active' => true,
                ]);

                $service = Service::create([
                    'name' => 'Layanan Gerai '.strtoupper($key),
                    'description' => 'Data sementara',
                    'price' => 25000,
                    'duration' => 30,
                    'category' => 'Potong rambut',
                    'active' => true,
                ]);

                $booking = Booking::create([
                    'user_id' => $customer->id,
                    'service_id' => $service->id,
                    'code' => 'BT-ISO-'.Str::upper(
                        Str::random(16)
                    ),
                    'booking_date' => $date,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes(30),
                    'service_name' => $service->name,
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
                ]);

                $booking->details()->create([
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'price' => 25000,
                    'duration' => 30,
                    'quantity' => 1,
                    'subtotal' => 25000,
                ]);

                $fixtures[$key] = [
                    'shop' => $shop,
                    'owner' => $owner,
                    'booking' => $booking,
                ];
            }

            $a = $fixtures['a'];
            $b = $fixtures['b'];

            $controller = app(
                ManajemenBookingController::class
            );

            $call = function (
                string $action,
                array $actor,
                array $requestContext,
                ?int $bookingId = null,
                array $input = []
            ) use (
                $context,
                $controller,
                $date
            ): array {
                $context->id = (int) $requestContext['shop']->id;

                $method = $action === 'update'
                    ? 'PATCH'
                    : 'GET';

                $input = $action === 'index'
                    ? array_replace(
                        ['date' => $date],
                        $input
                    )
                    : $input;

                $request = Request::create(
                    '/api/owner/bookings',
                    $method,
                    $method === 'GET' ? $input : [],
                    [],
                    [],
                    [
                        'HTTP_ACCEPT' => 'application/json',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                    $method === 'PATCH'
                        ? json_encode($input)
                        : null
                );

                $request->headers->set(
                    'X-BarberTime-Shop',
                    $requestContext['shop']->slug
                );

                $request->setUserResolver(
                    fn () => $actor['owner']
                );

                $request->attributes->set(
                    'shop',
                    $requestContext['shop']
                );

                $response = match ($action) {
                    'index' => $controller->index($request),

                    'show' => $controller->show(
                        $request,
                        $bookingId
                    ),

                    'update' => $controller->updateStatus(
                        $request,
                        $bookingId
                    ),

                    default => throw new RuntimeException(
                        'Tindakan pengujian tidak dikenal.'
                    ),
                };

                return [
                    'status' => $response->getStatusCode(),
                    'data' => $response->getData(true),
                ];
            };

            $ownList = $call('index', $a, $a);

            $check(
                'Daftar pengelola A hanya memuat booking gerai A',
                $ownList['status'] === 200
                    && $ownList['data']['pagination']['total'] === 1
                    && array_column(
                        $ownList['data']['bookings'],
                        'id'
                    ) === [(int) $a['booking']->id]
            );

            $otherList = $call('index', $b, $b);

            $check(
                'Daftar pengelola B hanya memuat booking gerai B',
                $otherList['status'] === 200
                    && $otherList['data']['pagination']['total'] === 1
                    && array_column(
                        $otherList['data']['bookings'],
                        'id'
                    ) === [(int) $b['booking']->id]
            );

            $spoofedList = $call('index', $a, $b);

            $check(
                'Header dan konteks B tidak mengganti daftar milik A',
                $spoofedList['status'] === 200
                    && (int) $spoofedList['data']['shop']['id']
                        === (int) $a['shop']->id
                    && array_column(
                        $spoofedList['data']['bookings'],
                        'id'
                    ) === [(int) $a['booking']->id]
            );

            $ownDetail = $call(
                'show',
                $a,
                $b,
                (int) $a['booking']->id
            );

            $check(
                'Detail tetap mengikuti kepemilikan akun saat header berbeda',
                $ownDetail['status'] === 200
                    && (int) $ownDetail['data']['shop']['id']
                        === (int) $a['shop']->id
                    && (int) $ownDetail['data']['booking']['id']
                        === (int) $a['booking']->id
            );

            $expectFailure(
                'Pengelola A ditolak membaca booking B',
                404,
                fn () => $call(
                    'show',
                    $a,
                    $a,
                    (int) $b['booking']->id
                )
            );

            $expectFailure(
                'Header B tidak memberi A akses ke detail booking B',
                404,
                fn () => $call(
                    'show',
                    $a,
                    $b,
                    (int) $b['booking']->id
                )
            );

            $cancel = [
                'status' => 'cancelled',
                'expected_status' => 'pending',
            ];

            $expectFailure(
                'Pengelola A ditolak mengubah booking B',
                404,
                fn () => $call(
                    'update',
                    $a,
                    $b,
                    (int) $b['booking']->id,
                    $cancel
                )
            );

            $expectFailure(
                'Pengelola B ditolak mengubah booking A',
                404,
                fn () => $call(
                    'update',
                    $b,
                    $a,
                    (int) $a['booking']->id,
                    $cancel
                )
            );

            $expectFailure(
                'Parameter shop_id ditolak pada daftar',
                422,
                fn () => $call(
                    'index',
                    $a,
                    $a,
                    null,
                    ['shop_id' => $b['shop']->id]
                ),
                'shop_id'
            );

            $expectFailure(
                'Parameter user_id ditolak pada daftar',
                422,
                fn () => $call(
                    'index',
                    $a,
                    $a,
                    null,
                    ['user_id' => $customer->id]
                ),
                'user_id'
            );

            $ownUpdate = $call(
                'update',
                $a,
                $b,
                (int) $a['booking']->id,
                $cancel
            );

            $check(
                'Perubahan dengan header B tetap terbatas pada booking milik A',
                $ownUpdate['status'] === 200
                    && (int) $ownUpdate['data']['shop']['id']
                        === (int) $a['shop']->id
                    && (int) $ownUpdate['data']['booking']['id']
                        === (int) $a['booking']->id
                    && $ownUpdate['data']['booking']['status']
                        === 'cancelled'
            );

            $storedB = Booking::withoutGlobalScope('shop')
                ->findOrFail($b['booking']->id);

            $check(
                'Booking gerai B tetap tidak berubah',
                $storedB->status === 'pending'
                    && $storedB->payment_status === 'unpaid'
                    && $storedB->queue_number === null
                    && (int) $storedB->total === 25000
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
                'Seluruh pemeriksaan pemisahan booking berhasil.'
            );
        } else {
            $this->error(
                'Pengujian belum selesai atau masih memiliki kegagalan.'
            );
        }

        return $exitCode;
    }
}