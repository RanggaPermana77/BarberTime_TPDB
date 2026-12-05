<?php

namespace Database\Seeders;

use App\Models\OperationalSchedule;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $context = app(ShopContext::class);
        $previousShopId = $context->id;

        try {
            DB::transaction(function () use ($context) {
                $shop = Shop::firstOrCreate(
                    ['slug' => 'barbertime'],
                    [
                        'name' => 'BarberTime',
                        'address' => 'Gerai BarberTime',
                        'subscription_until' => null,
                    ]
                );

                $context->id = $shop->id;

                $this->seedSchedules($shop);
                $this->seedServices($shop);

                if (app()->environment(['local', 'testing'])) {
                    $this->seedLocalAdmin($shop);
                }
            });
        } finally {
            $context->id = $previousShopId;
        }
    }

    private function seedSchedules(Shop $shop): void
    {
        foreach (range(1, 7) as $weekday) {
            OperationalSchedule::firstOrCreate(
                [
                    'shop_id' => $shop->id,
                    'weekday' => $weekday,
                ],
                [
                    'opens_at' => '09:00',
                    'closes_at' => '18:00',
                    'capacity' => 1,
                    'is_open' => true,
                ]
            );
        }
    }

    private function seedServices(Shop $shop): void
    {
        $services = [
            [
                'name' => 'Classic Haircut',
                'description' => 'Potong rambut dengan konsultasi gaya dan finishing.',
                'price' => 45000,
                'duration' => 30,
                'category' => 'Potong rambut',
            ],
            [
                'name' => 'Haircut & Wash',
                'description' => 'Potong rambut, cuci rambut, dan styling.',
                'price' => 65000,
                'duration' => 60,
                'category' => 'Potong rambut',
            ],
            [
                'name' => 'Beard Trim',
                'description' => 'Rapikan janggut dan kumis sesuai bentuk wajah.',
                'price' => 30000,
                'duration' => 30,
                'category' => 'Perawatan',
            ],
            [
                'name' => 'Complete Grooming',
                'description' => 'Potong rambut, cuci, styling, dan rapikan janggut.',
                'price' => 90000,
                'duration' => 60,
                'category' => 'Paket',
            ],
        ];

        foreach ($services as $service) {
            Service::firstOrCreate(
                [
                    'shop_id' => $shop->id,
                    'name' => $service['name'],
                ],
                [
                    'description' => $service['description'],
                    'price' => $service['price'],
                    'duration' => $service['duration'],
                    'category' => $service['category'],
                    'active' => true,
                    'sample' => true,
                ]
            );
        }
    }

    private function seedLocalAdmin(Shop $shop): void
    {
        $admin = User::firstOrNew([
            'email' => 'admin@barbertime.test',
        ]);

        if ($admin->exists) {
            if (
                $admin->role !== 'admin'
                || (int) $admin->shop_id !== $shop->id
            ) {
                throw new RuntimeException(
                    'Akun admin contoh sudah ada dengan role atau gerai berbeda. Periksa sebelum melanjutkan.'
                );
            }

            return;
        }

        $password = config('barbertime.seed_admin_password');

        if (! is_string($password) || strlen($password) < 8) {
            throw new RuntimeException(
                'Isi BARBERTIME_SEED_ADMIN_PASSWORD minimal 8 karakter pada .env.'
            );
        }

        $admin->fill([
            'name' => 'Admin BarberTime',
            'phone' => '000',
            'password' => $password,
        ]);

        $admin->forceFill([
            'role' => 'admin',
            'shop_id' => $shop->id,
        ])->save();
    }
}