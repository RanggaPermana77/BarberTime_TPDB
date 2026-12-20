<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingHistoryController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'customer',
            403,
            'Riwayat booking hanya tersedia untuk akun pelanggan.'
        );

        $validated = $request->validate([
            'page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100000',
            ],

            // Pemilik riwayat ditentukan dari akun yang login.
            'user_id' => ['missing'],
            'customer_id' => ['missing'],
        ]);

        $page = (int) ($validated['page'] ?? 1);
        $now = now();

        /*
         * Riwayat merupakan milik akun pelanggan dan mencakup
         * berbagai gerai.
         *
         * Scope gerai dilepas secara sengaja, tetapi filter
         * user_id wajib berasal dari akun yang sedang login.
         */
        $history = Booking::withoutGlobalScope('shop')
            ->where('user_id', $user->id)
            ->with([
                'shop:id,name,slug',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                10,
                [
                    'id',
                    'shop_id',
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
                    'created_at',
                ],
                'page',
                $page
            );

        $bookings = $history->getCollection()
            ->map(function (Booking $booking) use ($now): array {
                $expired = $booking->status === 'pending'
                    && in_array(
                        $booking->payment_status,
                        ['unpaid', 'pending'],
                        true
                    )
                    && $booking->expires_at !== null
                    && $booking->expires_at->lessThanOrEqualTo(
                        $now
                    );

                $shop = $booking->shop;

                return [
                    'id' => $booking->id,
                    'code' => $booking->code,

                    'shop' => $shop
                        ? [
                            'id' => $shop->id,
                            'name' => $shop->name,
                            'slug' => $shop->slug,
                        ]
                        : null,

                    // Nama layanan memakai snapshot booking.
                    'service_name' => $booking->service_name,

                    'booking_date' => $booking->booking_date,
                    'starts_at' => $booking->starts_at,
                    'ends_at' => $booking->ends_at,
                    'expires_at' => $booking->expires_at,

                    'status' => $booking->status,

                    // Status tampilan tidak mengubah database.
                    'display_status' => $expired
                        ? 'expired'
                        : $booking->status,

                    'expired' => $expired,
                    'payment_status' => $booking->payment_status,
                    'queue_number' => $booking->queue_number,
                    'total' => (int) $booking->total,
                    'created_at' => $booking->created_at,

                    // Detail dibuka dalam konteks gerai asal.
                    'detail_path' => $shop
                        ? '/b/'
                            .rawurlencode($shop->slug)
                            .'/booking/'
                            .$booking->id
                        : null,
                ];
            })
            ->values()
            ->all();

        return response()->json([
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
}