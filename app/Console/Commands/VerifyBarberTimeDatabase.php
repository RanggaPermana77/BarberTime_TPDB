<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\OperationalSchedule;
use App\Models\PaymentEvent;
use App\Models\Service;
use App\Models\Shop;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\ShopContext;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Throwable;

class VerifyBarberTimeDatabase extends Command
{
    protected $signature = 'barbertime:verify-database';

    protected $description = 'Memeriksa database BarberTime dengan data uji yang di-rollback';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Perintah ini hanya untuk local/testing.');

            return self::FAILURE;
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->error('Gunakan koneksi MySQL untuk pemeriksaan ini.');

            return self::FAILURE;
        }

        $context = app(ShopContext::class);
        $previousShopId = $context->id;
        $initialLevel = DB::transactionLevel();

        try {
            DB::beginTransaction();

            $this->verify($context);

            $this->info('SEMUA PEMERIKSAAN BERHASIL.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('GAGAL: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            try {
                while (DB::transactionLevel() > $initialLevel) {
                    DB::rollBack();
                }

                $this->line('Transaksi pengujian telah di-rollback.');
            } finally {
                $context->id = $previousShopId;
            }
        }
    }

    private function verify(ShopContext $context): void
    {
        $tables = [
            'shops',
            'users',
            'services',
            'operational_schedules',
            'bookings',
            'detail_bookings',
            'payment_events',
            'subscription_invoices',
        ];

        foreach ($tables as $table) {
            $this->check(
                Schema::hasTable($table),
                "Tabel {$table} tersedia"
            );
        }

        $defaultShop = Shop::where('slug', 'barbertime')->firstOrFail();
        $context->id = $defaultShop->id;

        $expectedServices = [
            'Classic Haircut' => [45000, 30],
            'Haircut & Wash' => [65000, 60],
            'Beard Trim' => [30000, 30],
            'Complete Grooming' => [90000, 60],
        ];

        foreach ($expectedServices as $name => [$price, $duration]) {
            $service = Service::where('name', $name)->firstOrFail();

            $this->check(
                $service->price === $price
                    && $service->duration === $duration
                    && $service->sample === true,
                "Data contoh {$name} sesuai"
            );
        }

        $weekdays = OperationalSchedule::orderBy('weekday')
            ->pluck('weekday')
            ->map(fn ($day) => (int) $day)
            ->all();

        $this->check(
            $weekdays === range(1, 7),
            'Gerai bawaan memiliki tujuh hari berbeda'
        );

        $admin = User::where('email', 'admin@barbertime.test')
            ->firstOrFail();

        $this->check(
            $admin->role === 'admin'
                && (int) $admin->shop_id === $defaultShop->id,
            'Admin contoh terhubung ke gerai bawaan'
        );

        $context->id = null;

        $this->check(
            Service::count() === 0
                && OperationalSchedule::count() === 0
                && Booking::count() === 0,
            'Query tanpa konteks tidak mengambil data gerai'
        );

        $tag = Str::lower(Str::random(12));

        $shopA = Shop::create([
            'name' => 'Gerai Uji A',
            'slug' => 'verify-a-'.$tag,
            'address' => 'Alamat pengujian',
        ]);

        $shopB = Shop::create([
            'name' => 'Gerai Uji B',
            'slug' => 'verify-b-'.$tag,
            'address' => 'Alamat pengujian',
        ]);

        $this->expectConstraint(
            fn () => Shop::create([
                'name' => 'Duplikat',
                'slug' => $shopA->slug,
                'address' => 'Alamat pengujian',
            ]),
            1062,
            'Slug gerai duplikat ditolak'
        );

        $context->id = $shopA->id;

        $serviceA = Service::create([
            'name' => 'Layanan Uji A',
            'description' => 'Data sementara',
            'price' => 45000,
            'duration' => 30,
        ]);

        OperationalSchedule::create([
            'weekday' => 1,
            'opens_at' => '09:00',
            'closes_at' => '18:00',
        ]);

        $this->expectConstraint(
            fn () => OperationalSchedule::create([
                'weekday' => 1,
                'opens_at' => '10:00',
                'closes_at' => '17:00',
            ]),
            1062,
            'Jadwal hari yang sama pada gerai sama ditolak'
        );

        $context->id = $shopB->id;

        $serviceB = Service::create([
            'name' => 'Layanan Uji B',
            'description' => 'Data sementara',
            'price' => 65000,
            'duration' => 60,
        ]);

        OperationalSchedule::create([
            'weekday' => 1,
            'opens_at' => '09:00',
            'closes_at' => '18:00',
        ]);

        $this->check(
            Service::find($serviceA->id) === null
                && Service::find($serviceB->id) !== null
                && OperationalSchedule::count() === 1,
            'Layanan dan jadwal terpisah menurut konteks gerai'
        );

        $context->id = null;
        $blocked = false;

        try {
            Service::create([
                'name' => 'Tanpa konteks',
                'description' => 'Harus ditolak',
                'price' => 45000,
                'duration' => 30,
            ]);
        } catch (LogicException $exception) {
            $blocked = true;
        }

        $this->check($blocked, 'Pembuatan layanan tanpa konteks ditolak');

        $context->id = $shopA->id;

        $customer = User::create([
            'name' => 'Pelanggan Uji',
            'email' => 'verify-'.$tag.'@example.test',
            'password' => Str::random(32),
            'phone' => '08123456789',
        ]);

        $this->check(
            $customer->fresh()->shop_id === null,
            'Pelanggan umum boleh tidak memiliki gerai'
        );

        $startsAt = now()->addDay()->startOfDay()->addHours(10);

        $booking = DB::transaction(function () use (
            $customer,
            $serviceA,
            $startsAt,
            $tag
        ) {
            $booking = Booking::create([
                'user_id' => $customer->id,
                'service_id' => $serviceA->id,
                'code' => 'BT-VERIFY-'.Str::upper($tag),
                'booking_date' => $startsAt->toDateString(),
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes(30),
                'queue_number' => 1,
                'service_name' => $serviceA->name,
                'total' => $serviceA->price,
                'payment_amount' => $serviceA->price,
                'expires_at' => now()->addMinutes(15),
            ]);

            $booking->details()->create([
                'service_id' => $serviceA->id,
                'service_name' => $serviceA->name,
                'price' => $serviceA->price,
                'duration' => $serviceA->duration,
                'quantity' => 1,
                'subtotal' => $serviceA->price,
            ]);

            return $booking;
        });

        $this->check(
            $booking->shop->id === $shopA->id
                && $booking->user->id === $customer->id
                && $booking->service->id === $serviceA->id
                && $booking->details()->count() === 1
                && $customer->bookings()->whereKey($booking->id)->exists(),
            'Relasi booking, pengguna, gerai, layanan, dan detail bekerja'
        );

        $duplicate = $booking->getAttributes();
        unset($duplicate['id']);
        $duplicate['code'] = 'BT-VERIFY-DUP-'.Str::upper($tag);

        $this->expectConstraint(
            fn () => DB::table('bookings')->insert($duplicate),
            1062,
            'Nomor antrean duplikat per gerai dan tanggal ditolak'
        );

        $invalid = $duplicate;
        $invalid['code'] = 'BT-VERIFY-FK-'.Str::upper($tag);
        $invalid['queue_number'] = 2;
        $invalid['user_id'] = (int) DB::table('users')->max('id') + 1;

        $this->expectConstraint(
            fn () => DB::table('bookings')->insert($invalid),
            1452,
            'Booking dengan pengguna yang tidak ada ditolak FK'
        );

        $serviceA->update([
            'name' => 'Nama Katalog Baru',
            'price' => 99000,
            'duration' => 60,
        ]);

        $detail = $booking->details()->firstOrFail();

        $this->check(
            $detail->service_name === 'Layanan Uji A'
                && $detail->price === 45000
                && $detail->duration === 30
                && $detail->subtotal === $detail->price * $detail->quantity
                && $booking->fresh()->total === 45000
                && $booking->fresh()->payment_amount === 45000,
            'Snapshot transaksi tetap setelah katalog berubah'
        );

        $context->id = $shopB->id;

        $this->check(
            Booking::find($booking->id) === null
                && $customer->bookings()->count() === 0,
            'Booking dan relasi riwayat terbatasi konteks gerai'
        );

        $context->id = $shopA->id;

        $event = PaymentEvent::create([
            'booking_id' => $booking->id,
            'status' => 'paid',
            'provider' => 'database-verification',
        ]);

        $this->check(
            $event->booking->id === $booking->id
                && $booking->paymentEvents()->count() === 1,
            'Relasi payment event bekerja'
        );

        $this->expectConstraint(
            fn () => PaymentEvent::create([
                'booking_id' => $booking->id,
                'status' => 'paid',
                'provider' => 'database-verification',
            ]),
            1062,
            'Event status pembayaran duplikat ditolak'
        );

        $invoice = SubscriptionInvoice::create([
            'shop_id' => $shopA->id,
            'code' => 'SUB-VERIFY-'.Str::upper($tag),
            'amount' => 99000,
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->check(
            $invoice->shop->id === $shopA->id
                && $shopA->subscriptionInvoices()
                    ->whereKey($invoice->id)->exists(),
            'Relasi invoice dan gerai bekerja'
        );

        $this->expectConstraint(
            fn () => SubscriptionInvoice::create([
                'shop_id' => $shopA->id,
                'code' => $invoice->code,
                'amount' => 99000,
                'expires_at' => now()->addMinutes(30),
            ]),
            1062,
            'Kode invoice duplikat ditolak'
        );

        $serviceA->delete();

        $this->check(
            Service::find($serviceA->id) === null
                && $booking->service()->first()?->id === $serviceA->id
                && $detail->service()->first()?->id === $serviceA->id
                && $detail->fresh()->service_id !== null,
            'Soft delete menyembunyikan katalog dan mempertahankan relasi historis'
        );

        $this->expectConstraint(
            fn () => $serviceA->forceDelete(),
            1451,
            'Hard delete layanan yang dipakai bookings dibatasi FK'
        );

        $event->delete();
        $booking->delete();

        $this->check(
            ! DB::table('detail_bookings')
                ->where('booking_id', $booking->id)->exists(),
            'Penghapusan fisik booking menghapus detail melalui cascade'
        );
    }

    private function check(bool $condition, string $label): void
    {
        if (! $condition) {
            throw new RuntimeException($label);
        }

        $this->info('PASS: '.$label);
    }

    private function expectConstraint(
        Closure $operation,
        int $expectedCode,
        string $label
    ): void {
        try {
            $operation();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== $expectedCode) {
                throw $exception;
            }

            $this->info('PASS: '.$label);

            return;
        }

        throw new RuntimeException('Constraint tidak bekerja: '.$label);
    }
}