<?php

namespace App\Console\Commands;

use App\Http\Controllers\ProfilGeraiController;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopContext;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class VerifyShopProfile extends Command
{
    protected $signature = 'barbertime:verify-shop-profile';

    protected $description =
        'Memeriksa profil gerai dengan data sementara';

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
                'name' => 'Gerai Uji Profil A',
                'slug' => 'profile-a-'.$suffix,
                'address' => 'Alamat awal gerai A',
                'subscription_until' => now()->addMonth(),
            ]);

            $shopB = Shop::create([
                'name' => 'Gerai Uji Profil B',
                'slug' => 'profile-b-'.$suffix,
                'address' => 'Alamat awal gerai B',
                'subscription_until' => now()->addMonth(),
            ]);

            $makeUser = function (
                string $label,
                string $role,
                ?Shop $shop = null
            ) use ($suffix, $password): User {
                return User::forceCreate([
                    'name' => 'Pengguna Uji Profil '.$label,
                    'email' => 'profile-'.$label.'-'
                        .$suffix.'@example.test',
                    'password' => $password,
                    'role' => $role,
                    'shop_id' => $shop?->id,
                    'is_active' => true,
                ]);
            };

            $ownerA = $makeUser('owner-a', 'admin', $shopA);
            $ownerB = $makeUser('owner-b', 'admin', $shopB);
            $customer = $makeUser('customer', 'customer');
            $unlinkedOwner = $makeUser('unlinked', 'admin');

            $controller = app(
                ProfilGeraiController::class
            );

            /*
             * Controller dipanggil langsung untuk menguji
             * logika profil dan isolasi gerai.
             * Middleware HTTP sudah diuji lewat browser.
             */
            $makeRequest = function (
                User $actor,
                Shop $requestShop,
                string $method = 'GET',
                array $body = []
            ) use ($context): Request {
                $context->id = (int) $requestShop->id;

                $request = Request::create(
                    '/api/owner/shop',
                    $method,
                    [],
                    [],
                    [],
                    [
                        'HTTP_ACCEPT' => 'application/json',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                    $method === 'GET'
                        ? null
                        : json_encode(
                            $body,
                            JSON_THROW_ON_ERROR
                        )
                );

                $request->headers->set(
                    'X-BarberTime-Shop',
                    $requestShop->slug
                );

                $request->setUserResolver(
                    fn () => $actor
                );

                $request->attributes->set(
                    'shop',
                    $requestShop
                );

                return $request;
            };

            $read = function (
                User $actor,
                Shop $requestShop
            ) use ($controller, $makeRequest): array {
                $response = $controller->show(
                    $makeRequest($actor, $requestShop)
                );

                if ($response->getStatusCode() !== 200) {
                    throw new RuntimeException(
                        'Respons membaca profil bukan HTTP 200.'
                    );
                }

                return $response->getData(true);
            };

            $update = function (
                User $actor,
                Shop $requestShop,
                array $body
            ) use ($controller, $makeRequest): array {
                $response = $controller->update(
                    $makeRequest(
                        $actor,
                        $requestShop,
                        'PATCH',
                        $body
                    )
                );

                if ($response->getStatusCode() !== 200) {
                    throw new RuntimeException(
                        'Respons menyimpan profil bukan HTTP 200.'
                    );
                }

                return $response->getData(true);
            };

            $snapshot = fn (Shop $shop): array =>
                Shop::findOrFail($shop->id)->toArray();

            $protectedData = function (
                Shop $shop
            ): array {
                $current = Shop::findOrFail($shop->id);

                return [
                    'id' => (int) $current->id,
                    'slug' => $current->slug,
                    'subscription_until' =>
                        $current->subscription_until?->toIso8601String(),
                    'created_at' =>
                        $current->created_at?->toIso8601String(),
                ];
            };

            $originalProtectedA = $protectedData($shopA);
            $originalB = $snapshot($shopB);

            $initial = $read($ownerA, $shopA);

            $check(
                'Membaca profil gerai milik akun',
                $initial['shop']['id'] === $shopA->id
                    && $initial['shop']['name'] === $shopA->name
                    && $initial['shop']['address'] === $shopA->address
                    && $initial['shop_active'] === true
            );

            $saved = $update($ownerA, $shopA, [
                'name' => '  Gerai Profil Baru  ',
                'address' => "  Jalan Uji Nomor 15\nYogyakarta  ",
            ]);

            $currentA = Shop::findOrFail($shopA->id);

            $check(
                'Nama dan alamat disimpan setelah spasi tepi dibersihkan',
                $currentA->name === 'Gerai Profil Baru'
                    && $currentA->address
                        === "Jalan Uji Nomor 15\nYogyakarta"
                    && $saved['shop']['name'] === $currentA->name
                    && $saved['shop']['address'] === $currentA->address
            );

            $reloaded = $read($ownerA, $shopA);

            $check(
                'Pembacaan ulang mengembalikan profil terbaru',
                $reloaded['shop'] === $saved['shop']
            );

            $check(
                'Perubahan profil mempertahankan identitas dan paket',
                $protectedData($shopA) === $originalProtectedA
                    && $saved['shop']['booking_path']
                        === '/b/'.$shopA->slug.'/booking'
            );

            $check(
                'Perubahan gerai A tidak mengubah gerai B',
                $snapshot($shopB) === $originalB
            );

            $spoofedRead = $read($ownerA, $shopB);

            $check(
                'Header dan konteks gerai B tetap membaca gerai A',
                $spoofedRead['shop'] === $reloaded['shop']
            );

            $spoofedSave = $update($ownerA, $shopB, [
                'name' => 'Gerai A Setelah Uji Header',
                'address' => 'Alamat A Setelah Uji Header',
            ]);

            $check(
                'Header gerai B tetap memperbarui gerai A saja',
                $spoofedSave['shop']['id'] === $shopA->id
                    && Shop::findOrFail($shopA->id)->name
                        === 'Gerai A Setelah Uji Header'
                    && $snapshot($shopB) === $originalB
                    && $protectedData($shopA)
                        === $originalProtectedA
            );

            $beforeReverseA = $snapshot($shopA);

            $reverse = $update($ownerB, $shopA, [
                'name' => 'Gerai B Setelah Uji Header',
                'address' => 'Alamat B Setelah Uji Header',
            ]);

            $check(
                'Pengelola B dengan header A hanya memperbarui gerai B',
                $reverse['shop']['id'] === $shopB->id
                    && Shop::findOrFail($shopB->id)->name
                        === 'Gerai B Setelah Uji Header'
                    && $snapshot($shopA) === $beforeReverseA
            );

            $validBody = [
                'name' => 'Nama Valid',
                'address' => 'Alamat Valid',
            ];

            $beforeValidationA = $snapshot($shopA);
            $beforeValidationB = $snapshot($shopB);

            $invalidCases = [
                ['Nama kosong', 'name', '   '],
                ['Nama bukan teks', 'name', ['nama']],
                ['Nama terlalu panjang', 'name', str_repeat('A', 256)],
                ['Alamat kosong', 'address', '   '],
                ['Alamat bukan teks', 'address', ['alamat']],
                ['Alamat terlalu panjang', 'address', str_repeat('A', 2001)],
                ['ID gerai', 'id', $shopB->id],
                ['Parameter shop_id', 'shop_id', $shopB->id],
                ['Parameter user_id', 'user_id', $ownerB->id],
                ['Slug gerai', 'slug', 'slug-terlarang'],
                [
                    'Masa aktif paket',
                    'subscription_until',
                    '2035-01-01 00:00:00',
                ],
                [
                    'Waktu pembuatan',
                    'created_at',
                    '2035-01-01 00:00:00',
                ],
                [
                    'Waktu pembaruan',
                    'updated_at',
                    '2035-01-01 00:00:00',
                ],
            ];

            foreach ($invalidCases as [$label, $field, $value]) {
                $expectFailure(
                    'Menolak: '.$label,
                    422,
                    fn () => $update(
                        $ownerA,
                        $shopB,
                        array_replace(
                            $validBody,
                            [$field => $value]
                        )
                    )
                );
            }

            $expectFailure(
                'Menolak formulir tanpa nama',
                422,
                fn () => $update(
                    $ownerA,
                    $shopA,
                    ['address' => 'Alamat Valid']
                )
            );

            $expectFailure(
                'Menolak formulir tanpa alamat',
                422,
                fn () => $update(
                    $ownerA,
                    $shopA,
                    ['name' => 'Nama Valid']
                )
            );

            $check(
                'Penolakan validasi tidak mengubah kedua gerai',
                $snapshot($shopA) === $beforeValidationA
                    && $snapshot($shopB) === $beforeValidationB
            );

            $maximum = $update($ownerA, $shopA, [
                'name' => str_repeat('N', 255),
                'address' => str_repeat('A', 2000),
            ]);

            $check(
                'Batas 255 karakter nama dan 2000 karakter alamat diterima',
                $maximum['shop']['name'] === str_repeat('N', 255)
                    && $maximum['shop']['address']
                        === str_repeat('A', 2000)
            );

            $beforeDeniedA = $snapshot($shopA);
            $beforeDeniedB = $snapshot($shopB);

            $expectFailure(
                'Menolak pelanggan membaca profil pengelola',
                403,
                fn () => $read($customer, $shopA)
            );

            $expectFailure(
                'Menolak pelanggan memperbarui profil gerai',
                403,
                fn () => $update(
                    $customer,
                    $shopA,
                    $validBody
                )
            );

            $expectFailure(
                'Menolak pengelola tanpa gerai membaca profil',
                403,
                fn () => $read(
                    $unlinkedOwner,
                    $shopA
                )
            );

            $expectFailure(
                'Menolak pengelola tanpa gerai menyimpan profil',
                403,
                fn () => $update(
                    $unlinkedOwner,
                    $shopA,
                    $validBody
                )
            );

            $check(
                'Penolakan akses tidak mengubah profil gerai',
                $snapshot($shopA) === $beforeDeniedA
                    && $snapshot($shopB) === $beforeDeniedB
            );

            $shopA->forceFill([
                'subscription_until' => now()->subDay(),
            ])->save();

            $inactiveProtected = $protectedData($shopA);

            $inactiveRead = $read($ownerA, $shopA);

            $check(
                'Profil tetap dapat dibaca ketika paket habis',
                $inactiveRead['shop']['id'] === $shopA->id
                    && $inactiveRead['shop_active'] === false
            );

            $inactiveSave = $update($ownerA, $shopB, [
                'name' => 'Gerai A Paket Tidak Aktif',
                'address' => 'Alamat terbaru gerai A',
            ]);

            $check(
                'Profil dapat diperbarui tanpa mengaktifkan paket',
                $inactiveSave['shop']['id'] === $shopA->id
                    && $inactiveSave['shop']['name']
                        === 'Gerai A Paket Tidak Aktif'
                    && $inactiveSave['shop_active'] === false
                    && $protectedData($shopA)
                        === $inactiveProtected
                    && $snapshot($shopB) === $beforeDeniedB
            );

            $check(
                'Relasi akun pengelola tetap terhubung ke gerai semula',
                (int) $ownerA->fresh()->shop_id === $shopA->id
                    && (int) $ownerB->fresh()->shop_id === $shopB->id
                    && $customer->fresh()->shop_id === null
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
                'Seluruh pemeriksaan profil gerai berhasil.'
            );
        } else {
            $this->error(
                'Pengujian belum selesai atau masih memiliki kegagalan.'
            );
        }

        return $exitCode;
    }
}