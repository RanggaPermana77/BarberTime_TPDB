<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Shop;
use App\Services\MidtransService;
use App\Services\SlotAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BookingPaymentController extends Controller
{
    private const HOLD_MINUTES = 15;

    public function __invoke(
        Request $request,
        int $bookingId,
        MidtransService $midtrans
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'customer',
            403,
            'Pembayaran booking hanya tersedia untuk akun pelanggan.'
        );

        $shop = $request->attributes->get('shop');

        abort_unless(
            $shop instanceof Shop,
            404,
            'Gerai tidak ditemukan.'
        );

        return DB::transaction(function () use (
            $request,
            $bookingId,
            $midtrans,
            $user,
            $shop
        ): JsonResponse {
            $booking = Booking::where('shop_id', $shop->id)
                ->where('user_id', $user->id)
                ->whereKey($bookingId)
                ->lockForUpdate()
                ->firstOrFail();

            $request->validate(
                [
                    'shop_id' => ['missing'],
                    'user_id' => ['missing'],
                    'total' => ['missing'],
                    'payment_amount' => ['missing'],
                    'payment_status' => ['missing'],
                    'queue_number' => ['missing'],
                ],
                [
                    'missing' => ':attribute ditentukan oleh sistem.',
                ]
            );

            abort_unless(
                $booking->status === 'pending'
                    && in_array(
                        $booking->payment_status,
                        ['unpaid', 'pending'],
                        true
                    ),
                409,
                'Booking ini tidak sedang menunggu pembayaran.'
            );

            abort_if(
                ! $booking->expires_at
                    || $booking->expires_at->lessThanOrEqualTo(now()),
                409,
                'Batas pembayaran booking sudah berakhir. Silakan buat booking baru.'
            );

            abort_if(
                ! $booking->starts_at
                    || $booking->starts_at->lessThanOrEqualTo(now()),
                409,
                'Waktu kunjungan sudah lewat. Silakan pilih jadwal baru.'
            );

            $currentShop = Shop::findOrFail($shop->id);

            abort_unless(
                $currentShop->active(),
                403,
                'Gerai belum menerima pembayaran booking karena paket tidak aktif.'
            );

            abort_unless(
                config('barbertime.payment_driver') === 'midtrans',
                503,
                'Pembayaran Midtrans belum diaktifkan.'
            );

            abort_unless(
                parse_url(
                    (string) config('barbertime.midtrans_snap_url'),
                    PHP_URL_HOST
                ) === 'app.sandbox.midtrans.com',
                503,
                'Konfigurasi pembayaran harus menggunakan Midtrans Sandbox.'
            );

            if ($booking->snap_token) {
                return $this->paymentResponse(
                    $booking,
                    'https://app.sandbox.midtrans.com/snap/v2/vtweb/'
                        .rawurlencode($booking->snap_token),
                    true
                );
            }

            $total = (int) $booking->total;

            abort_unless(
                $total > 0,
                422,
                'Pembayaran Midtrans memerlukan total tagihan lebih dari nol.'
            );

            $details = $booking->details()
                ->orderBy('id')
                ->get();

            abort_if(
                $details->isEmpty(),
                409,
                'Rincian layanan booking belum tersedia.'
            );

            $items = [];
            $detailTotal = 0;

            foreach ($details as $detail) {
                $price = (int) $detail->price;
                $quantity = (int) $detail->quantity;

                abort_unless(
                    $price >= 0 && $quantity >= 1,
                    409,
                    'Rincian harga atau jumlah layanan tidak valid.'
                );

                $subtotal = $price * $quantity;

                abort_unless(
                    $subtotal === (int) $detail->subtotal,
                    409,
                    'Subtotal rincian layanan tidak sesuai.'
                );

                $detailTotal += $subtotal;

                $items[] = [
                    'id' => 'DETAIL-'.$detail->id,
                    'price' => $price,
                    'quantity' => $quantity,
                    'name' => Str::limit(
                        (string) $detail->service_name,
                        50,
                        ''
                    ),
                ];
            }

            abort_unless(
                $detailTotal === $total
                    && (int) $booking->payment_amount === $total,
                409,
                'Nominal tagihan booking tidak sesuai dengan rincian layanan.'
            );

            // Awal periode dihitung dari batas booking,
            // bukan waktu pelanggan membuka pembayaran.
            $expiryStart = $booking->expires_at
                ->copy()
                ->subMinutes(self::HOLD_MINUTES)
                ->setTimezone(SlotAvailabilityService::TIMEZONE);

            $payload = [
                'transaction_details' => [
                    'order_id' => $booking->code,
                    'gross_amount' => $total,
                ],

                'item_details' => $items,

                'customer_details' => [
                    'first_name' => $user->name,
                    'email' => $user->email,
                ],

                'credit_card' => [
                    'secure' => true,
                ],

                'expiry' => [
                    'start_time' => $expiryStart->format(
                        'Y-m-d H:i:s O'
                    ),
                    'unit' => 'minutes',
                    'duration' => self::HOLD_MINUTES,
                ],
            ];

            if (filled($user->phone)) {
                $payload['customer_details']['phone'] = $user->phone;
            }

            // Hanya kegagalan layanan Midtrans yang ditangani
            // sebagai respons 502.
            try {
                $transaction = $midtrans->createTransaction(
                    $payload
                );
            } catch (RuntimeException $exception) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 502);
            }

            $redirectUrl = (string) $transaction['redirect_url'];
            $token = (string) $transaction['token'];

            abort_unless(
                parse_url($redirectUrl, PHP_URL_SCHEME) === 'https'
                    && parse_url(
                        $redirectUrl,
                        PHP_URL_HOST
                    ) === 'app.sandbox.midtrans.com',
                502,
                'Alamat pembayaran dari Midtrans tidak sesuai.'
            );

            abort_unless(
                $token !== '' && Str::length($token) <= 255,
                502,
                'Token pembayaran Midtrans tidak valid.'
            );

            $booking->forceFill([
                'snap_token' => $token,
            ])->save();

            $booking->paymentEvents()->create([
                'status' => 'snap_created',
                'provider' => 'midtrans',
            ]);

            return $this->paymentResponse(
                $booking,
                $redirectUrl,
                false
            );
        });
    }

    private function paymentResponse(
        Booking $booking,
        string $redirectUrl,
        bool $reused
    ): JsonResponse {
        return response()->json([
            'message' => $reused
                ? 'Halaman pembayaran booking siap dilanjutkan.'
                : 'Transaksi pembayaran booking berhasil disiapkan.',
            'booking_id' => $booking->id,
            'code' => $booking->code,
            'amount' => (int) $booking->total,
            'expires_at' => $booking->expires_at,
            'redirect_url' => $redirectUrl,
            'reused' => $reused,
        ], $reused ? 200 : 201);
    }
}