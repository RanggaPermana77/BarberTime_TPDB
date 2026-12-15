<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\OperationalSchedule;
use App\Models\Service;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class SlotAvailabilityService
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const INTERVAL_MINUTES = 15;

    public function calculate(
        Shop $shop,
        Service $service,
        string $date
    ): array {
        $now = CarbonImmutable::now(self::TIMEZONE);

        $day = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            self::TIMEZONE
        );

        $weekday = $day->isoWeekday();
        $duration = (int) $service->duration;

        abort_if(
            $duration < 1,
            422,
            'Durasi layanan belum valid.'
        );

        $schedule = OperationalSchedule::where(
            'shop_id',
            $shop->id
        )
            ->where('weekday', $weekday)
            ->first();

        $result = [
            'date' => $date,
            'weekday' => $weekday,
            'timezone' => self::TIMEZONE,
            'duration' => $duration,
            'interval_minutes' => self::INTERVAL_MINUTES,
            'is_open' => (bool) ($schedule?->is_open ?? false),
            'capacity' => (int) ($schedule?->capacity ?? 0),
            'slots' => [],
            'message' => null,
        ];

        if (! $schedule || ! $schedule->is_open) {
            $result['message'] = 'Gerai tutup pada tanggal yang dipilih.';

            return $result;
        }

        $opensAt = CarbonImmutable::createFromFormat(
            '!Y-m-d H:i',
            $date.' '.$schedule->opens_at,
            self::TIMEZONE
        );

        $closesAt = CarbonImmutable::createFromFormat(
            '!Y-m-d H:i',
            $date.' '.$schedule->closes_at,
            self::TIMEZONE
        );

        $capacity = (int) $schedule->capacity;

        if ($closesAt <= $opensAt || $capacity < 1) {
            $result['message'] = 'Jadwal operasional belum valid.';

            return $result;
        }

        $operationalMinutes = (int) (
            ($closesAt->getTimestamp() - $opensAt->getTimestamp()) / 60
        );

        if ($duration > $operationalMinutes) {
            $result['message'] = 'Durasi layanan melebihi jam operasional.';

            return $result;
        }

        // Kolom datetime booking mengikuti timezone aplikasi.
        // Batas pencarian dikonversi dari WIB ke timezone tersebut.
        $databaseTimezone = config('app.timezone', 'UTC');

        $opensForDatabase = $opensAt
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        $closesForDatabase = $closesAt
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        $nowForDatabase = $now
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        $bookings = Booking::where('shop_id', $shop->id)
            ->where('starts_at', '<', $closesForDatabase)
            ->where('ends_at', '>', $opensForDatabase)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->where(function (Builder $query) use (
                $nowForDatabase
            ) {
                $query->where('payment_status', 'paid')
                    ->orWhere(function (Builder $pending) use (
                        $nowForDatabase
                    ) {
                        $pending->where('status', 'pending')
                            ->whereIn(
                                'payment_status',
                                ['unpaid', 'pending']
                            )
                            ->where(
                                'expires_at',
                                '>',
                                $nowForDatabase
                            );
                    });
            })
            ->get([
                'starts_at',
                'ends_at',
            ]);

        $intervals = $bookings
            ->map(function (Booking $booking): array {
                return [
                    'start' => $booking->starts_at->getTimestamp(),
                    'end' => $booking->ends_at->getTimestamp(),
                ];
            })
            ->all();

        $slots = [];

        for (
            $startsAt = $opensAt;
            $startsAt->addMinutes($duration) <= $closesAt;
            $startsAt = $startsAt->addMinutes(self::INTERVAL_MINUTES)
        ) {
            if ($startsAt <= $now) {
                continue;
            }

            $endsAt = $startsAt->addMinutes($duration);

            $occupied = $this->maximumOverlap(
                $intervals,
                $startsAt->getTimestamp(),
                $endsAt->getTimestamp()
            );

            $remaining = max(0, $capacity - $occupied);

            $slots[] = [
                'time' => $startsAt->format('H:i'),
                'ends_time' => $endsAt->format('H:i'),
                'starts_at' => $startsAt->toIso8601String(),
                'ends_at' => $endsAt->toIso8601String(),
                'capacity' => $capacity,
                'remaining' => $remaining,
                'available' => $remaining > 0,
            ];
        }

        $result['slots'] = $slots;

        if ($slots === []) {
            $result['message'] = 'Tidak ada pilihan jam yang masih dapat digunakan.';
        } elseif (! collect($slots)->contains('available', true)) {
            $result['message'] = 'Seluruh pilihan jam sudah penuh.';
        }

        return $result;
    }

    private function maximumOverlap(
        array $intervals,
        int $startsAt,
        int $endsAt
    ): int {
        $events = [];

        foreach ($intervals as $interval) {
            $overlapStart = max($startsAt, $interval['start']);
            $overlapEnd = min($endsAt, $interval['end']);

            if ($overlapStart >= $overlapEnd) {
                continue;
            }

            $events[] = [
                'time' => $overlapStart,
                'change' => 1,
            ];

            $events[] = [
                'time' => $overlapEnd,
                'change' => -1,
            ];
        }

        usort(
            $events,
            function (array $first, array $second): int {
                $timeOrder = $first['time'] <=> $second['time'];

                if ($timeOrder !== 0) {
                    return $timeOrder;
                }

                // Booking yang selesai diproses sebelum booking
                // yang mulai pada waktu yang sama.
                return $first['change'] <=> $second['change'];
            }
        );

        $occupied = 0;
        $maximum = 0;

        foreach ($events as $event) {
            $occupied += $event['change'];
            $maximum = max($maximum, $occupied);
        }

        return $maximum;
    }
}