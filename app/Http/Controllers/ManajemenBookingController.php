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

class ManajemenBookingController extends Controller
{
    private const STATUSES = [
        'pending',
        'confirmed',
        'in_progress',
        'completed',
        'cancelled',
        'expired',
        'payment_review',
    ];

    public function index(Request $request): JsonResponse
    {
        $shop = $this->ownerShop($request);

        $data = $request->validate([
            'date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'status' => [
                'nullable',
                Rule::in(array_merge(
                    ['all'],
                    self::STATUSES
                )),
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100000',
            ],
            'shop_id' => ['missing'],
            'user_id' => ['missing'],
        ]);

        $now = CarbonImmutable::now(
            SlotAvailabilityService::TIMEZONE
        );

        $date = $data['date'] ?? $now->toDateString();
        $status = $data['status'] ?? 'all';
        $page = (int) ($data['page'] ?? 1);

        $nowForDatabase = $now
            ->setTimezone(config('app.timezone', 'UTC'))
            ->format('Y-m-d H:i:s');

        $query = $this->shopBookings((int) $shop->id)
            ->where('booking_date', $date);

        if ($status === 'pending') {
            $query->where('status', 'pending')
                ->whereIn(
                    'payment_status',
                    ['unpaid', 'pending']
                )
                ->where('expires_at', '>', $nowForDatabase);
        } elseif ($status === 'expired') {
            $query->where(function (Builder $expired) use (
                $nowForDatabase
            ): void {
                $expired->where('status', 'expired')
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
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        $history = $query
            ->with([
                'user:id,name',
                'details:id,booking_id,price,quantity,subtotal',
            ])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(
                10,
                [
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
                    'email_status',
                    'email_sent_at',
                    'created_at',
                    'updated_at',
                ],
                'page',
                $page
            );

        $bookings = $history->getCollection()
            ->map(
                fn (Booking $booking): array =>
                    $this->bookingData($booking, $now)
            )
            ->values()
            ->all();

        return response()->json([
            'shop' => $this->shopData($shop),

            'filters' => [
                'date' => $date,
                'status' => $status,
                'timezone' => SlotAvailabilityService::TIMEZONE,
            ],

            'bookings' => $bookings,

            'pagination' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
                'has_more_pages' => $history->hasMorePages(),
            ],

            'server_time' => $now->toIso8601String(),
        ]);
    }

    public function show(
        Request $request,
        int $bookingId
    ): JsonResponse {
        $shop = $this->ownerShop($request);

        $booking = $this->shopBookings((int) $shop->id)
            ->whereKey($bookingId)
            ->firstOrFail();

        $now = CarbonImmutable::now(
            SlotAvailabilityService::TIMEZONE
        );

        return response()->json(
            $this->detailData($shop, $booking, $now)
        );
    }

    public function updateStatus(
        Request $request,
        int $bookingId
    ): JsonResponse {
        $shop = $this->ownerShop($request);

        $data = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'confirmed',
                    'in_progress',
                    'completed',
                    'cancelled',
                ]),
            ],

            // Status yang terakhir dilihat pada antarmuka.
            'expected_status' => [
                'required',
                Rule::in(self::STATUSES),
            ],

            'id' => ['missing'],
            'shop_id' => ['missing'],
            'user_id' => ['missing'],
            'service_id' => ['missing'],
            'total' => ['missing'],
            'payment_amount' => ['missing'],
            'payment_status' => ['missing'],
            'queue_number' => ['missing'],
            'paid_at' => ['missing'],
            'expires_at' => ['missing'],
            'snap_token' => ['missing'],
        ]);

        return DB::transaction(function () use (
            $shop,
            $bookingId,
            $data
        ): JsonResponse {
            // Urutan lock konsisten: gerai, kemudian booking.
            $lockedShop = Shop::whereKey($shop->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedShop->active(),
                403,
                'Paket gerai tidak aktif. Aktifkan atau perpanjang paket terlebih dahulu.'
            );

            $booking = $this->shopBookings(
                (int) $lockedShop->id
            )
                ->whereKey($bookingId)
                ->lockForUpdate()
                ->firstOrFail();

            $booking->load('details');

            $now = CarbonImmutable::now(
                SlotAvailabilityService::TIMEZONE
            );

            /*
             * Permintaan ulang dengan target yang sudah tercapai
             * tidak mengubah pembayaran atau nomor antrean.
             */
            if ($booking->status === $data['status']) {
                return response()->json(array_merge(
                    $this->detailData(
                        $lockedShop,
                        $booking,
                        $now
                    ),
                    [
                        'message' => 'Status booking sudah sesuai. Tidak ada perubahan tambahan.',
                        'reused' => true,
                    ]
                ));
            }

            abort_unless(
                $booking->status === $data['expected_status'],
                409,
                'Status booking sudah berubah. Muat ulang detail sebelum melanjutkan.'
            );

            if (
                $data['status'] === 'in_progress'
                && $booking->status === 'confirmed'
            ) {
                abort_if(
                    ! $booking->starts_at
                        || $booking->starts_at->getTimestamp()
                            > $now->getTimestamp(),
                    409,
                    'Pelayanan belum dapat dimulai sebelum jadwal kunjungan.'
                );
            }

            $actions = $this->statusActions($booking, $now);

            abort_unless(
                array_key_exists($data['status'], $actions),
                409,
                'Perubahan status tidak tersedia untuk kondisi booking ini. Periksa status dan informasi pembayarannya.'
            );

            /*
             * Hanya status booking yang diubah.
             * Nomor antrean, snapshot, dan pembayaran dipertahankan.
             */
            $booking->forceFill([
                'status' => $data['status'],
            ])->save();

            return response()->json(array_merge(
                $this->detailData(
                    $lockedShop,
                    $booking,
                    $now
                ),
                [
                    'message' => 'Status booking berhasil diperbarui.',
                    'reused' => false,
                ]
            ));
        }, 3);
    }

    private function ownerShop(Request $request): Shop
    {
        $user = $request->user();

        abort_unless(
            $user
                && $user->role === 'admin'
                && $user->shop_id,
            403,
            'Pengelolaan booking hanya tersedia untuk pengelola gerai.'
        );

        $shop = Shop::findOrFail($user->shop_id);

        abort_unless(
            $shop->active(),
            403,
            'Paket gerai tidak aktif. Aktifkan atau perpanjang paket terlebih dahulu.'
        );

        return $shop;
    }

    private function shopBookings(int $shopId): Builder
    {
        return Booking::withoutGlobalScope('shop')
            ->where('shop_id', $shopId);
    }

    private function shopData(Shop $shop): array
    {
        return [
            'id' => $shop->id,
            'name' => $shop->name,
            'slug' => $shop->slug,
        ];
    }

    private function expired(
        Booking $booking,
        CarbonImmutable $now
    ): bool {
        return $booking->status === 'pending'
            && in_array(
                $booking->payment_status,
                ['unpaid', 'pending'],
                true
            )
            && $booking->expires_at !== null
            && $booking->expires_at->getTimestamp()
                <= $now->getTimestamp();
    }

    private function amountMatches(Booking $booking): bool
    {
        $booking->loadMissing('details');

        if ($booking->details->isEmpty()) {
            return false;
        }

        $total = 0;

        foreach ($booking->details as $detail) {
            $price = (int) $detail->price;
            $quantity = (int) $detail->quantity;
            $subtotal = (int) $detail->subtotal;

            if (
                $price < 0
                || $quantity < 1
                || $price * $quantity !== $subtotal
            ) {
                return false;
            }

            $total += $subtotal;
        }

        return $total === (int) $booking->total
            && (int) $booking->payment_amount
                === (int) $booking->total;
    }

    private function requiresReview(Booking $booking): bool
    {
        return $booking->status === 'payment_review'
            || $booking->payment_status === 'review'
            || ! $this->amountMatches($booking);
    }

    private function statusActions(
        Booking $booking,
        CarbonImmutable $now
    ): array {
        if ($this->expired($booking, $now)) {
            return [];
        }

        if (in_array(
            $booking->status,
            ['completed', 'cancelled', 'expired'],
            true
        )) {
            return [];
        }

        if ($booking->status === 'pending') {
            return [
                'cancelled' => 'Batalkan booking',
            ];
        }

        if ($booking->status === 'payment_review') {
            return [
                'cancelled' => 'Batalkan booking',
            ];
        }

        $paidAndQueued = $booking->payment_status === 'paid'
            && $booking->paid_at !== null
            && $booking->queue_number !== null
            && (int) $booking->total > 0
            && ! $this->requiresReview($booking);

        if ($booking->status === 'confirmed') {
            $actions = [];

            if (
                $paidAndQueued
                && $booking->starts_at
                && $booking->starts_at->getTimestamp()
                    <= $now->getTimestamp()
            ) {
                $actions['in_progress'] = 'Mulai pelayanan';
            }

            $actions['cancelled'] = 'Batalkan booking';

            return $actions;
        }

        if ($booking->status === 'in_progress') {
            $actions = [];

            if ($paidAndQueued) {
                $actions['confirmed'] =
                    'Kembalikan ke menunggu pelayanan';

                $actions['completed'] =
                    'Selesaikan pelayanan';
            }

            $actions['cancelled'] = 'Batalkan booking';

            return $actions;
        }

        return [];
    }

    private function bookingData(
        Booking $booking,
        CarbonImmutable $now
    ): array {
        $expired = $this->expired($booking, $now);
        $actions = $this->statusActions($booking, $now);

        $statusActions = [];

        foreach ($actions as $status => $label) {
            $statusActions[] = [
                'status' => $status,
                'label' => $label,
            ];
        }

        return [
            'id' => $booking->id,
            'code' => $booking->code,
            'customer_name' => $booking->user?->name
                ?? 'Pelanggan tidak tersedia',
            'service_name' => $booking->service_name,
            'booking_date' => $booking->booking_date,
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'expires_at' => $booking->expires_at,
            'status' => $booking->status,
            'display_status' => $expired
                ? 'expired'
                : $booking->status,
            'expired' => $expired,
            'payment_status' => $booking->payment_status,
            'queue_number' => $booking->queue_number,
            'total' => (int) $booking->total,
            'payment_amount' => (int) $booking->payment_amount,
            'paid_at' => $booking->paid_at,
            'email_status' => $booking->email_status,
            'email_sent_at' => $booking->email_sent_at,
            'requires_review' => $this->requiresReview($booking),
            'status_actions' => $statusActions,
            'created_at' => $booking->created_at,
            'updated_at' => $booking->updated_at,
        ];
    }

    private function detailData(
        Shop $shop,
        Booking $booking,
        CarbonImmutable $now
    ): array {
        $booking->load([
            'user:id,name,email,phone',
            'details' => fn ($query) =>
                $query->orderBy('id'),
            'paymentEvents' => fn ($query) =>
                $query->orderByDesc('id')->limit(20),
        ]);

        $details = $booking->details
            ->map(fn ($detail): array => [
                'id' => $detail->id,
                'service_id' => $detail->service_id,
                'service_name' => $detail->service_name,
                'price' => (int) $detail->price,
                'duration' => (int) $detail->duration,
                'quantity' => (int) $detail->quantity,
                'subtotal' => (int) $detail->subtotal,
            ])
            ->values()
            ->all();

        $events = $booking->paymentEvents
            ->map(fn ($event): array => [
                'id' => $event->id,
                'status' => $event->status,
                'provider' => $event->provider,
                'created_at' => $event->created_at,
            ])
            ->values()
            ->all();

        return [
            'shop' => $this->shopData($shop),

            'booking' => array_merge(
                $this->bookingData($booking, $now),
                [
                    'customer' => $booking->user
                        ? [
                            'id' => $booking->user->id,
                            'name' => $booking->user->name,
                            'email' => $booking->user->email,
                            'phone' => $booking->user->phone,
                        ]
                        : null,

                    'details' => $details,
                    'payment_events' => $events,
                ]
            ),

            'payment_summary' => [
                'total' => (int) $booking->total,
                'detail_total' => (int) $booking->details->sum(
                    fn ($detail): int =>
                        (int) $detail->subtotal
                ),
                'payment_amount' => (int) $booking->payment_amount,
                'amount_matches' => $this->amountMatches($booking),
                'payment_status' => $booking->payment_status,
                'paid_at' => $booking->paid_at,
                'requires_review' => $this->requiresReview($booking),
            ],

            'server_time' => $now->toIso8601String(),
        ];
    }
}