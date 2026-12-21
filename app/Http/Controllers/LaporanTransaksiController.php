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
use Illuminate\Validation\Rule;

class LaporanTransaksiController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user
                && $user->role === 'admin'
                && $user->shop_id,
            403,
            'Laporan transaksi hanya tersedia untuk pengelola gerai.'
        );

        $shop = Shop::findOrFail($user->shop_id);

        abort_unless(
            $shop->active(),
            403,
            'Paket gerai tidak aktif. Aktifkan atau perpanjang paket terlebih dahulu.'
        );

        $requestedType = $request->input('type', 'daily');

        $rules = [
            'type' => [
                'sometimes',
                Rule::in(['daily', 'monthly']),
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100000',
            ],
            'shop_id' => ['missing'],
            'user_id' => ['missing'],
        ];

        if ($requestedType === 'monthly') {
            $rules['month'] = [
                'nullable',
                'date_format:Y-m',
            ];

            $rules['date'] = ['missing'];
        } else {
            $rules['date'] = [
                'nullable',
                'date_format:Y-m-d',
            ];

            $rules['month'] = ['missing'];
        }

        $data = $request->validate($rules);

        $now = CarbonImmutable::now(
            SlotAvailabilityService::TIMEZONE
        );

        $type = $data['type'] ?? 'daily';
        $page = (int) ($data['page'] ?? 1);

        if ($type === 'monthly') {
            $month = $data['month'] ?? $now->format('Y-m');

            $start = CarbonImmutable::createFromFormat(
                '!Y-m',
                $month,
                SlotAvailabilityService::TIMEZONE
            );

            $end = $start->addMonth();
        } else {
            $date = $data['date'] ?? $now->toDateString();

            $start = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $date,
                SlotAvailabilityService::TIMEZONE
            );

            $end = $start->addDay();
        }

        $databaseTimezone = config('app.timezone', 'UTC');

        $startForDatabase = $start
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        $endForDatabase = $end
            ->setTimezone($databaseTimezone)
            ->format('Y-m-d H:i:s');

        return DB::transaction(function () use (
            $shop,
            $type,
            $page,
            $start,
            $end,
            $startForDatabase,
            $endForDatabase,
            $now
        ): JsonResponse {
            /*
             * Seluruh transaksi selalu dibatasi oleh gerai
             * yang terhubung dengan akun pengelola.
             */
            $transactions = Booking::withoutGlobalScope('shop')
                ->where('shop_id', $shop->id)
                ->whereNotNull('paid_at')
                ->where('paid_at', '>=', $startForDatabase)
                ->where('paid_at', '<', $endForDatabase)
                ->whereIn(
                    'payment_status',
                    ['paid', 'review']
                )
                ->where(function (Builder $query): void {
                    $query->whereIn(
                        'status',
                        [
                            'confirmed',
                            'in_progress',
                            'completed',
                            'cancelled',
                            'payment_review',
                        ]
                    )->orWhere('payment_status', 'review');
                });

            $recognized = (clone $transactions)
                ->where('payment_status', 'paid')
                ->whereIn(
                    'status',
                    [
                        'confirmed',
                        'in_progress',
                        'completed',
                    ]
                );

            $cancelled = (clone $transactions)
                ->where('status', 'cancelled')
                ->where('payment_status', 'paid');

            $review = (clone $transactions)
                ->where(function (Builder $query): void {
                    $query->where('status', 'payment_review')
                        ->orWhere('payment_status', 'review');
                });

            $summary = [
                'transactions_total' => (clone $transactions)
                    ->count(),

                'payments_count' => (clone $recognized)
                    ->count(),

                'payments_amount' => (int) (clone $recognized)
                    ->sum('payment_amount'),

                'cancelled_payments_count' => (clone $cancelled)
                    ->count(),

                'cancelled_payments_amount' =>
                    (int) (clone $cancelled)
                        ->sum('payment_amount'),

                'review_payments_count' => (clone $review)
                    ->count(),

                'review_payments_amount' =>
                    (int) (clone $review)
                        ->sum('payment_amount'),
            ];

            /*
             * Isi seluruh tanggal periode, termasuk tanggal
             * tanpa transaksi. Tidak bergantung pada tabel
             * timezone MySQL untuk pengelompokan WIB.
             */
            $daily = [];

            for (
                $day = $start;
                $day < $end;
                $day = $day->addDay()
            ) {
                $key = $day->toDateString();

                $daily[$key] = [
                    'date' => $key,
                    'payments_count' => 0,
                    'payments_amount' => 0,
                    'cancelled_payments_count' => 0,
                    'cancelled_payments_amount' => 0,
                    'review_payments_count' => 0,
                    'review_payments_amount' => 0,
                ];
            }

            foreach (
                (clone $transactions)
                    ->orderBy('id')
                    ->cursor([
                        'id',
                        'paid_at',
                        'payment_amount',
                        'status',
                        'payment_status',
                    ]) as $transaction
            ) {
                $key = CarbonImmutable::instance(
                    $transaction->paid_at
                )
                    ->setTimezone(
                        SlotAvailabilityService::TIMEZONE
                    )
                    ->toDateString();

                if (! isset($daily[$key])) {
                    continue;
                }

                $category = $this->category($transaction);

                $prefix = match ($category) {
                    'cancelled' => 'cancelled_payments',
                    'review' => 'review_payments',
                    default => 'payments',
                };

                $daily[$key][$prefix.'_count'] += 1;

                $daily[$key][$prefix.'_amount'] +=
                    (int) $transaction->payment_amount;
            }

            $history = (clone $transactions)
                ->with('user:id,name')
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->paginate(
                    10,
                    [
                        'id',
                        'user_id',
                        'code',
                        'service_name',
                        'booking_date',
                        'starts_at',
                        'status',
                        'payment_status',
                        'queue_number',
                        'total',
                        'payment_amount',
                        'paid_at',
                    ],
                    'page',
                    $page
                );

            $rows = $history->getCollection()
                ->map(fn (Booking $booking): array => [
                    'id' => $booking->id,
                    'code' => $booking->code,
                    'customer_name' => $booking->user?->name
                        ?? 'Pelanggan tidak tersedia',
                    'service_name' => $booking->service_name,
                    'booking_date' => $booking->booking_date,
                    'starts_at' => $booking->starts_at,
                    'status' => $booking->status,
                    'payment_status' => $booking->payment_status,
                    'queue_number' => $booking->queue_number,
                    'total' => (int) $booking->total,
                    'payment_amount' => (int) $booking->payment_amount,
                    'paid_at' => $booking->paid_at,
                    'category' => $this->category($booking),
                    'detail_path' =>
                        '/admin/booking/'.$booking->id,
                ])
                ->values()
                ->all();

            return response()->json([
                'shop' => [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'slug' => $shop->slug,
                ],

                'period' => [
                    'type' => $type,
                    'date' => $type === 'daily'
                        ? $start->toDateString()
                        : null,
                    'month' => $type === 'monthly'
                        ? $start->format('Y-m')
                        : null,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->subDay()->toDateString(),
                    'timezone' => SlotAvailabilityService::TIMEZONE,
                    'basis' => 'paid_at',
                ],

                'summary' => $summary,
                'daily' => array_values($daily),
                'transactions' => $rows,

                'pagination' => [
                    'current_page' => $history->currentPage(),
                    'last_page' => $history->lastPage(),
                    'per_page' => $history->perPage(),
                    'total' => $history->total(),
                    'has_more_pages' => $history->hasMorePages(),
                ],

                'server_time' => $now->toIso8601String(),
            ]);
        });
    }

    private function category(Booking $booking): string
    {
        if (
            $booking->status === 'payment_review'
            || $booking->payment_status === 'review'
        ) {
            return 'review';
        }

        if ($booking->status === 'cancelled') {
            return 'cancelled';
        }

        return 'recognized';
    }
}