<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Shop;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user
                && $user->role === 'admin'
                && $user->shop_id,
            403,
            'Dashboard hanya tersedia untuk pengelola gerai.'
        );

        $shop = Shop::findOrFail($user->shop_id);

        abort_unless(
            $shop->active(),
            403,
            'Paket gerai tidak aktif. Aktifkan atau perpanjang paket terlebih dahulu.'
        );

        $data = $request->validate([
            'date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'shop_id' => ['missing'],
            'user_id' => ['missing'],
        ]);

        $now = CarbonImmutable::now(
            SlotAvailabilityService::TIMEZONE
        );

        $date = $data['date'] ?? $now->toDateString();

        $day = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            SlotAvailabilityService::TIMEZONE
        );

        $databaseTimezone = config('app.timezone', 'UTC');

        $paymentStart = $day
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        $paymentEnd = $day
            ->addDay()
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        $nowForDatabase = $now
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        return DB::transaction(function () use (
            $shop,
            $date,
            $now,
            $nowForDatabase,
            $paymentStart,
            $paymentEnd
        ): JsonResponse {
            $visits = $this->shopBookings((int) $shop->id)
                ->where('booking_date', $date);

            $pending = (clone $visits)
                ->where('status', 'pending')
                ->whereIn(
                    'payment_status',
                    ['unpaid', 'pending']
                )
                ->where('expires_at', '>', $nowForDatabase);

            $expired = (clone $visits)
                ->where(function (Builder $query) use (
                    $nowForDatabase
                ): void {
                    $query->where('status', 'expired')
                        ->orWhere(function (Builder $pending) use (
                            $nowForDatabase
                        ): void {
                            $pending->where('status', 'pending')
                                ->whereIn(
                                    'payment_status',
                                    ['unpaid', 'pending']
                                )
                                ->where(
                                    'expires_at',
                                    '<=',
                                    $nowForDatabase
                                );
                        });
                });

            /*
             * Antrean aktif mencakup pelanggan yang menunggu
             * maupun yang sedang dilayani.
             */
            $queue = (clone $visits)
                ->whereIn(
                    'status',
                    ['confirmed', 'in_progress']
                )
                ->where('payment_status', 'paid')
                ->whereNotNull('queue_number');

            /*
             * Perubahan pelayanan tidak menghapus pembayaran
             * yang sudah tercatat lunas.
             */
            $payments = $this->shopBookings((int) $shop->id)
                ->where('payment_status', 'paid')
                ->whereIn(
                    'status',
                    [
                        'confirmed',
                        'in_progress',
                        'completed',
                    ]
                )
                ->where('paid_at', '>=', $paymentStart)
                ->where('paid_at', '<', $paymentEnd);

            $summary = [
                'bookings_total' => (clone $visits)->count(),

                'bookings_pending' => (clone $pending)->count(),

                'bookings_confirmed' => (clone $visits)
                    ->where('status', 'confirmed')
                    ->count(),

                'bookings_in_progress' => (clone $visits)
                    ->where('status', 'in_progress')
                    ->count(),

                'bookings_completed' => (clone $visits)
                    ->where('status', 'completed')
                    ->count(),

                'bookings_cancelled' => (clone $visits)
                    ->where('status', 'cancelled')
                    ->count(),

                'bookings_expired' => (clone $expired)->count(),

                'bookings_review' => (clone $visits)
                    ->where('status', 'payment_review')
                    ->count(),

                'queue_total' => (clone $queue)->count(),

                'payments_count' => (clone $payments)->count(),

                'payments_amount' => (int) (clone $payments)
                    ->sum('payment_amount'),
            ];

            $columns = [
                'id',
                'user_id',
                'code',
                'service_name',
                'booking_date',
                'starts_at',
                'ends_at',
                'expires_at',
                'status',
                'payment_status',
                'queue_number',
                'total',
                'payment_amount',
                'paid_at',
                'created_at',
            ];

            $latestBookings = (clone $visits)
                ->with('user:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get($columns)
                ->map(
                    fn (Booking $booking): array =>
                        $this->bookingRow($booking, $now)
                )
                ->values()
                ->all();

            $queueBookings = (clone $queue)
                ->with('user:id,name')
                ->orderBy('starts_at')
                ->orderBy('queue_number')
                ->orderBy('id')
                ->limit(10)
                ->get($columns)
                ->map(
                    fn (Booking $booking): array =>
                        $this->bookingRow($booking, $now)
                )
                ->values()
                ->all();

            $latestPayments = (clone $payments)
                ->with('user:id,name')
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get($columns)
                ->map(
                    fn (Booking $booking): array =>
                        $this->bookingRow($booking, $now)
                )
                ->values()
                ->all();

            return response()->json([
                'shop' => [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'slug' => $shop->slug,
                    'subscription_until' =>
                        $shop->subscription_until,
                ],

                'period' => [
                    'date' => $date,
                    'timezone' => SlotAvailabilityService::TIMEZONE,
                ],

                'summary' => $summary,
                'latest_bookings' => $latestBookings,
                'queue' => $queueBookings,
                'latest_payments' => $latestPayments,
                'list_limit' => 10,
                'server_time' => $now->toIso8601String(),
            ]);
        });
    }

    private function shopBookings(int $shopId): Builder
    {
        return Booking::withoutGlobalScope('shop')
            ->where('shop_id', $shopId);
    }

    private function bookingRow(
        Booking $booking,
        CarbonImmutable $now
    ): array {
        $expired = $booking->status === 'pending'
            && in_array(
                $booking->payment_status,
                ['unpaid', 'pending'],
                true
            )
            && $booking->expires_at !== null
            && $booking->expires_at->getTimestamp()
                <= $now->getTimestamp();

        return [
            'id' => $booking->id,
            'code' => $booking->code,
            'customer_name' => $booking->user?->name
                ?? 'Pelanggan tidak tersedia',
            'service_name' => $booking->service_name,
            'booking_date' => $booking->booking_date,
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => $booking->status,
            'display_status' => $expired
                ? 'expired'
                : $booking->status,
            'payment_status' => $booking->payment_status,
            'queue_number' => $booking->queue_number,
            'total' => (int) $booking->total,
            'payment_amount' => (int) $booking->payment_amount,
            'paid_at' => $booking->paid_at,
        ];
    }
}