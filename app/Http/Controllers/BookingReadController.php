<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingReadController extends Controller
{
    public function __invoke(
        Request $request,
        int $bookingId
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'customer',
            403,
            'Informasi booking hanya tersedia untuk akun pelanggan.'
        );

        $shop = $request->attributes->get('shop');

        abort_unless(
            $shop instanceof Shop,
            404,
            'Gerai tidak ditemukan.'
        );

        $booking = Booking::where('shop_id', $shop->id)
            ->where('user_id', $user->id)
            ->whereKey($bookingId)
            ->with('details')
            ->firstOrFail();

        $expired = $booking->status === 'pending'
            && in_array(
                $booking->payment_status,
                ['unpaid', 'pending'],
                true
            )
            && $booking->expires_at
            && $booking->expires_at->lessThanOrEqualTo(now());

        return response()->json([
            'shop' => [
                'id' => $shop->id,
                'name' => $shop->name,
                'slug' => $shop->slug,
            ],
            'booking' => $booking,
            'expired' => (bool) $expired,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}