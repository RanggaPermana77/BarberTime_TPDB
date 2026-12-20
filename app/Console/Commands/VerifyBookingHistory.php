<?php

namespace App\Console\Commands;

use App\Http\Controllers\BookingHistoryController;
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
use Throwable;

class VerifyBookingHistory extends Command
{
    protected $signature = 'barbertime:verify-booking-history';

    protected $description =
        'Memeriksa riwayat pelanggan menggunakan data sementara';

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

        try {
            DB::beginTransaction();

            $suffix = Str::lower(Str::random(12));

            $firstUser = User::forceCreate([
                'name' => 'Pelanggan Uji Riwayat Pertama',
                'email' => 'history-first-'.$suffix.'@example.test',
                'password' => Hash::make(Str::random(40)),
                'role' => 'customer',
                'shop_id' => null,
            ]);

            $secondUser = User::forceCreate([
                'name' => 'Pelanggan Uji Riwayat Kedua',
                'email' => 'history-second-'.$suffix.'@example.test',
                'password' => Hash::make(Str::random(40)),
                'role' => 'customer',
                'shop_id' => null,
            ]);

            $firstShop = Shop::create([
                'name' => 'Gerai Riwayat Aktif',
                'slug' => 'history-active-'.$suffix,
                'address' => 'Alamat pengujian sementara',
                'subscription_until' => now()->addMonth(),
            ]);

            $secondShop = Shop::create([
                'name' => 'Gerai Riwayat Tidak Aktif',
                'slug' => 'history-inactive-'.$suffix,
                'address' => 'Alamat pengujian sementara',
                'subscription_until' => now()->subDay(),
            ]);

            $check(
                'Kondisi gerai pengujian sesuai',
                $firstShop->active()
                    && ! $secondShop->active()
            );

            $context->id = (int) $firstShop->id;

            $firstService = Service::create([
                'name' => 'Layanan Gerai Pertama',
                'description' => 'Data sementara',
                'price' => 25000,
                'duration' => 30,
                'category' => 'Potong rambut',
                'active' => true,
                'is_sample' => false,
            ]);

            $context->id = (int) $secondShop->id;

            $secondService = Service::create([
                'name' => 'Layanan Gerai Kedua',
                'description' => 'Data sementara',
                'price' => 25000,
                'duration' => 30,
                'category' => 'Potong rambut',
                'active' => true,
                'is_sample' => false,
            ]);

            $day = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            )->addDay()->startOfDay();

            $makeBooking = function (
                User $customer,
                Shop $shop,
                Service $service,
                int $index
            ) use (
                $context,
                $day
            ): Booking {
                $context->id = (int) $shop->id;

                $startsAt = $day
                    ->setTime(9, 0)
                    ->addMinutes($index * 30)
                    ->setTimezone(
                        config('app.timezone', 'UTC')
                    );

                $paid = $index === 1;

                $booking = Booking::create([
                    'user_id' => $customer->id,
                    'service_id' => $service->id,
                    'code' => 'BT-HISTORY-'.Str::upper(
                        Str::random(14)
                    ),
                    'booking_date' => $day->toDateString(),
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes(30),
                    'service_name' => 'Snapshot Layanan '.$index,
                    'total' => 25000,
                    'payment_amount' => 25000,
                    'status' => $paid ? 'confirmed' : 'pending',
                    'payment_status' => $paid ? 'paid' : 'unpaid',
                    'queue_number' => $paid ? 1 : null,
                    'expires_at' => $index === 0
                        ? now()->subMinute()
                        : now()->addMinutes(15),
                    'paid_at' => $paid ? now() : null,
                    'snap_token' => 'token-internal-'.$index,
                    'email_status' => 'pending',
                    'email_sent_at' => null,
                ]);

                $booking->details()->create([
                    'service_id' => $service->id,
                    'service_name' => 'Snapshot Layanan '.$index,
                    'price' => 25000,
                    'duration' => 30,
                    'quantity' => 1,
                    'subtotal' => 25000,
                ]);

                return $booking;
            };

            $ownedBookings = [];

            for ($index = 0; $index < 11; $index++) {
                $useFirstShop = $index % 2 === 0;

                $ownedBookings[] = $makeBooking(
                    $firstUser,
                    $useFirstShop ? $firstShop : $secondShop,
                    $useFirstShop ? $firstService : $secondService,
                    $index
                );
            }

            $otherBooking = $makeBooking(
                $secondUser,
                $firstShop,
                $firstService,
                20
            );

            /*
             * Dibuat belakangan sehingga seharusnya menjadi
             * baris pertama jika filter pelanggan tidak bekerja.
             */
            $controller = app(
                BookingHistoryController::class
            );

            $readHistory = function (
                User $customer,
                Shop $shop,
                array $query = []
            ) use (
                $context,
                $controller
            ): array {
                $context->id = (int) $shop->id;

                $request = Request::create(
                    '/api/bookings',
                    'GET',
                    $query
                );

                $request->headers->set(
                    'Accept',
                    'application/json'
                );

                $request->headers->set(
                    'X-BarberTime-Shop',
                    $shop->slug
                );

                $request->setUserResolver(
                    fn () => $customer
                );

                $request->attributes->set('shop', $shop);

                $response = $controller($request);

                if ($response->getStatusCode() !== 200) {
                    throw new RuntimeException(
                        'Riwayat tidak menghasilkan HTTP 200.'
                    );
                }

                return $response->getData(true);
            };

            $firstPage = $readHistory(
                $firstUser,
                $firstShop,
                ['page' => 1]
            );

            $secondPage = $readHistory(
                $firstUser,
                $firstShop,
                ['page' => 2]
            );

            $check(
                'Total hanya menghitung booking pelanggan sendiri',
                $firstPage['pagination']['total'] === 11
                    && $secondPage['pagination']['total'] === 11
            );

            $check(
                'Halaman pertama berisi sepuluh booking',
                count($firstPage['bookings']) === 10
                    && $firstPage['pagination']['per_page'] === 10
                    && $firstPage['pagination']['current_page'] === 1
                    && $firstPage['pagination']['last_page'] === 2
                    && $firstPage['pagination']['has_more_pages'] === true
            );

            $check(
                'Halaman kedua berisi satu booking',
                count($secondPage['bookings']) === 1
                    && $secondPage['pagination']['current_page'] === 2
                    && $secondPage['pagination']['has_more_pages'] === false
            );

            $firstIds = array_column(
                $firstPage['bookings'],
                'id'
            );

            $secondIds = array_column(
                $secondPage['bookings'],
                'id'
            );

            $expectedIds = array_reverse(
                array_map(
                    fn (Booking $booking): int =>
                        (int) $booking->id,
                    $ownedBookings
                )
            );

            $allRows = array_merge(
                $firstPage['bookings'],
                $secondPage['bookings']
            );

            $allIds = array_column($allRows, 'id');

            $check(
                'Urutan booking terbaru sesuai dan tidak berulang',
                $allIds === $expectedIds
                    && count(array_unique($allIds)) === 11
                    && array_intersect($firstIds, $secondIds) === []
            );

            $check(
                'Booking pelanggan lain tidak masuk ke riwayat',
                ! in_array(
                    (int) $otherBooking->id,
                    $allIds,
                    true
                )
            );

            $shopIds = array_unique(
                array_map(
                    fn (array $row): int =>
                        (int) $row['shop']['id'],
                    $allRows
                )
            );

            $check(
                'Riwayat mencakup dua gerai milik akun yang sama',
                count($shopIds) === 2
                    && in_array(
                        (int) $firstShop->id,
                        $shopIds,
                        true
                    )
                    && in_array(
                        (int) $secondShop->id,
                        $shopIds,
                        true
                    )
            );

            $inactiveRows = array_filter(
                $allRows,
                fn (array $row): bool =>
                    (int) $row['shop']['id']
                        === (int) $secondShop->id
            );

            $check(
                'Riwayat gerai dengan paket tidak aktif tetap terlihat',
                count($inactiveRows) === 5
            );

            $sameHistory = $readHistory(
                $firstUser,
                $secondShop,
                ['page' => 1]
            );

            $check(
                'Konteks gerai tidak mengganti pemilik atau cakupan riwayat',
                array_column(
                    $sameHistory['bookings'],
                    'id'
                ) === $firstIds
                    && $sameHistory['pagination']['total'] === 11
            );

            $otherHistory = $readHistory(
                $secondUser,
                $firstShop
            );

            $check(
                'Pelanggan kedua hanya melihat booking sendiri',
                $otherHistory['pagination']['total'] === 1
                    && count($otherHistory['bookings']) === 1
                    && (int) $otherHistory['bookings'][0]['id']
                        === (int) $otherBooking->id
            );

            $pathsCorrect = true;
            $internalFieldsHidden = true;

            foreach ($allRows as $row) {
                $expectedPath = '/b/'
                    .rawurlencode($row['shop']['slug'])
                    .'/booking/'
                    .$row['id'];

                if ($row['detail_path'] !== $expectedPath) {
                    $pathsCorrect = false;
                }

                foreach ([
                    'snap_token',
                    'user_id',
                    'payment_events',
                ] as $internalField) {
                    if (array_key_exists($internalField, $row)) {
                        $internalFieldsHidden = false;
                    }
                }
            }

            $check(
                'Tautan detail menggunakan gerai asal setiap booking',
                $pathsCorrect
            );

            $check(
                'Respons daftar tidak memuat token atau data internal tersebut',
                $internalFieldsHidden
            );

            $expiredRow = $secondPage['bookings'][0];

            $check(
                'Pending melewati batas waktu ditampilkan kedaluwarsa',
                (int) $expiredRow['id']
                    === (int) $ownedBookings[0]->id
                    && $expiredRow['status'] === 'pending'
                    && $expiredRow['display_status'] === 'expired'
                    && $expiredRow['expired'] === true
            );

            $context->id = (int) $firstShop->id;

            $check(
                'Membaca riwayat tidak mengubah status booking di database',
                $ownedBookings[0]->fresh()->status === 'pending'
                    && $ownedBookings[0]->fresh()->payment_status
                        === 'unpaid'
            );

            /*
             * Katalog berubah dan layanan dihapus.
             * Nama di riwayat harus tetap memakai snapshot.
             */
            $firstService->forceFill([
                'name' => 'Nama Katalog Sudah Berubah',
            ])->save();

            $firstService->delete();

            $snapshotHistory = $readHistory(
                $firstUser,
                $firstShop,
                ['page' => 1]
            );

            $snapshotRow = collect(
                $snapshotHistory['bookings']
            )->firstWhere(
                'id',
                $ownedBookings[10]->id
            );

            $check(
                'Snapshot tetap tampil setelah layanan diubah dan dihapus',
                $snapshotRow !== null
                    && $snapshotRow['service_name']
                        === 'Snapshot Layanan 10'
            );

            $invalidQueries = [
                [
                    'name' => 'Menolak halaman nol',
                    'query' => ['page' => 0],
                    'field' => 'page',
                ],
                [
                    'name' => 'Menolak halaman bukan angka',
                    'query' => ['page' => 'abc'],
                    'field' => 'page',
                ],
                [
                    'name' => 'Menolak parameter user_id',
                    'query' => ['user_id' => $secondUser->id],
                    'field' => 'user_id',
                ],
                [
                    'name' => 'Menolak parameter customer_id',
                    'query' => ['customer_id' => $secondUser->id],
                    'field' => 'customer_id',
                ],
            ];

            foreach ($invalidQueries as $test) {
                $rejected = false;

                try {
                    $readHistory(
                        $firstUser,
                        $firstShop,
                        $test['query']
                    );
                } catch (ValidationException $exception) {
                    $rejected = $exception->status === 422
                        && array_key_exists(
                            $test['field'],
                            $exception->errors()
                        );
                }

                $check($test['name'], $rejected);
            }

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
            ['Pengujian', 'Hasil', 'Keterangan'],
            $results
        );

        $this->info(
            'Transaksi dibatalkan. Data sementara pengujian tidak disimpan.'
        );

        if ($exitCode === self::SUCCESS) {
            $this->info(
                'Seluruh pemeriksaan riwayat booking berhasil.'
            );
        } else {
            $this->error(
                'Pengujian belum selesai atau masih memiliki kegagalan.'
            );
        }

        return $exitCode;
    }
}