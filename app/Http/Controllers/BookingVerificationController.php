<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Shop;
use App\Services\BookingConfirmationService;
use App\Services\MidtransService;
use App\Services\SlotAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class BookingVerificationController extends Controller
{
    public function __invoke(
        Request $request,
        int $bookingId,
        MidtransService $midtrans,
        SlotAvailabilityService $availability
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'customer',
            403,
            'Pemeriksaan pembayaran booking hanya untuk akun pelanggan.'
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
            ->firstOrFail();

        abort_unless(
            $booking->snap_token,
            409,
            'Buka pembayaran Midtrans untuk booking ini terlebih dahulu.'
        );

        try {
            $remote = $midtrans->transactionStatus(
                $booking->code
            );
        } catch (RuntimeException $exception) {
            $notFound = $exception->getMessage()
                === 'Transaksi belum ditemukan pada Midtrans.';

            return response()->json([
                'message' => $notFound
                    ? 'Status pembayaran belum tersedia. Pilih metode pembayaran pada halaman Midtrans terlebih dahulu.'
                    : $exception->getMessage(),
            ], $notFound ? 409 : 502);
        }

        return DB::transaction(function () use (
            $shop,
            $bookingId,
            $user,
            $remote,
            $availability
        ): JsonResponse {
            $lockedShop = Shop::whereKey($shop->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBooking = Booking::where(
                'shop_id',
                $lockedShop->id
            )
                ->where('user_id', $user->id)
                ->whereKey($bookingId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                ($remote['order_id'] ?? null)
                    === $lockedBooking->code,
                409,
                'Kode transaksi Midtrans tidak sesuai dengan booking.'
            );

            abort_unless(
                $this->amountMatches(
                    $remote['gross_amount'] ?? null,
                    (int) $lockedBooking->total
                ),
                409,
                'Nominal pembayaran tidak sesuai dengan tagihan booking.'
            );

            if (isset($remote['currency'])) {
                abort_unless(
                    $remote['currency'] === 'IDR',
                    409,
                    'Mata uang pembayaran tidak sesuai.'
                );
            }

            $status = (string) (
                $remote['transaction_status'] ?? ''
            );

            $fraudStatus = $remote['fraud_status'] ?? null;

            $successful = (
                $status === 'settlement'
                && (
                    $fraudStatus === null
                    || $fraudStatus === 'accept'
                )
            ) || (
                $status === 'capture'
                && $fraudStatus === 'accept'
            );

            if (! $successful) {
                return $this->handleUnsuccessful(
                    $lockedBooking,
                    $status
                );
            }

            abort_unless(
                (string) ($remote['status_code'] ?? '') === '200'
                    && ! empty($remote['transaction_id']),
                409,
                'Informasi keberhasilan pembayaran belum lengkap.'
            );

            $lockedBooking->paymentEvents()->firstOrCreate([
                'status' => $status,
                'provider' => 'midtrans',
            ]);

            if ($lockedBooking->status === 'payment_review') {
                return $this->result(
                    $lockedBooking,
                    false,
                    $status,
                    'Pembayaran booking ini sedang menunggu peninjauan pengelola.'
                );
            }

            /*
             * Pembatalan oleh pengelola tidak dibalik oleh
             * pemeriksaan ulang pembayaran yang sudah tercatat.
             *
             * Tidak melakukan pengembalian dana otomatis.
             */
            if (
                $lockedBooking->status === 'cancelled'
                && $lockedBooking->payment_status === 'paid'
                && $lockedBooking->paid_at !== null
            ) {
                return $this->result(
                    $lockedBooking,
                    false,
                    $status,
                    'Pembayaran sudah tercatat, tetapi booking telah dibatalkan. Hubungi pengelola untuk tindak lanjut pembayaran.'
                );
            }

            /*
             * Pembayaran yang sudah tervalidasi tidak
             * mengembalikan status pelayanan ke confirmed.
             */
            if (
                $lockedBooking->payment_status === 'paid'
                && $lockedBooking->queue_number !== null
                && in_array(
                    $lockedBooking->status,
                    [
                        'confirmed',
                        'in_progress',
                        'completed',
                    ],
                    true
                )
            ) {
                return $this->result(
                    $lockedBooking,
                    false,
                    $status,
                    'Pembayaran booking sudah diverifikasi sebelumnya. Status pelayanan dan nomor antrean tetap dipertahankan.'
                );
            }

            $canConfirm = $lockedBooking->status === 'pending'
                && $lockedBooking->queue_number === null
                && $lockedShop->active()
                && $availability->remainingForBooking(
                    $lockedBooking
                ) > 0;

            if (! $canConfirm) {
                $lockedBooking->forceFill([
                    'status' => 'payment_review',
                    'payment_status' => 'paid',
                    'paid_at' => $lockedBooking->paid_at ?? now(),
                ])->save();

                $lockedBooking->paymentEvents()->firstOrCreate([
                    'status' => 'paid_review',
                    'provider' => 'midtrans',
                ]);

                return $this->result(
                    $lockedBooking,
                    false,
                    $status,
                    'Pembayaran diterima, tetapi booking belum dapat dikonfirmasi karena status gerai, jadwal, atau kapasitas telah berubah. Hubungi pengelola untuk peninjauan.'
                );
            }

            $lastQueue = Booking::where(
                'shop_id',
                $lockedShop->id
            )
                ->where(
                    'booking_date',
                    $lockedBooking->booking_date
                )
                ->max('queue_number');

            $queueNumber = (int) $lastQueue + 1;

            $lockedBooking->forceFill([
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'payment_amount' => (int) $lockedBooking->total,
                'paid_at' => now(),
                'queue_number' => $queueNumber,
            ])->save();

            return $this->result(
                $lockedBooking,
                true,
                $status,
                'Pembayaran terverifikasi. Booking dikonfirmasi dan nomor antrean berhasil diterbitkan.'
            );
        }, 3);
    }

    private function handleUnsuccessful(
        Booking $booking,
        string $status
    ): JsonResponse {
        $booking->paymentEvents()->firstOrCreate([
            'status' => $status,
            'provider' => 'midtrans',
        ]);

        if ($booking->status === 'payment_review') {
            return $this->result(
                $booking,
                false,
                $status,
                'Pembayaran booking ini memerlukan peninjauan pengelola.'
            );
        }

        if ($booking->payment_status === 'paid') {
            if ($status === 'pending') {
                return $this->result(
                    $booking,
                    false,
                    $status,
                    'Booking sudah tercatat lunas. Status terbaru Midtrans belum konsisten; silakan periksa kembali.'
                );
            }

            $booking->forceFill([
                'status' => 'payment_review',
                'payment_status' => 'review',
            ])->save();

            return $this->result(
                $booking,
                false,
                $status,
                'Status pembayaran yang sebelumnya lunas telah berubah pada Midtrans. Hubungi pengelola untuk peninjauan.'
            );
        }

        if ($booking->status === 'pending') {
            if ($status === 'expire') {
                $booking->forceFill([
                    'status' => 'expired',
                    'payment_status' => 'expired',
                ])->save();
            } elseif ($status === 'cancel') {
                $booking->forceFill([
                    'status' => 'cancelled',
                    'payment_status' => 'cancelled',
                ])->save();
            } elseif (in_array(
                $status,
                ['pending', 'deny', 'failure'],
                true
            )) {
                $booking->forceFill([
                    'payment_status' => 'pending',
                ])->save();
            }
        }

        return $this->result(
            $booking,
            false,
            $status,
            'Pembayaran belum berhasil tervalidasi. Booking belum dikonfirmasi dan nomor antrean tidak diterbitkan.'
        );
    }

    private function amountMatches(
        mixed $received,
        int $expected
    ): bool {
        if (
            $expected <= 0
            || ! (
                is_string($received)
                || is_int($received)
                || is_float($received)
            )
        ) {
            return false;
        }

        $pattern = '/^'
            .preg_quote((string) $expected, '/')
            .'(?:\.0{1,2})?$/D';

        return preg_match(
            $pattern,
            (string) $received
        ) === 1;
    }

    private function result(
        Booking $booking,
        bool $applied,
        string $paymentStatus,
        string $message
    ): JsonResponse {
        $currentBooking = $booking->fresh();
        $currentBooking->load('details');

        if (
            in_array(
                $currentBooking->status,
                [
                    'confirmed',
                    'in_progress',
                    'completed',
                ],
                true
            )
            && $currentBooking->payment_status === 'paid'
            && $currentBooking->queue_number !== null
            && $currentBooking->email_sent_at === null
        ) {
            $bookingId = (int) $currentBooking->id;
            $shopId = (int) $currentBooking->shop_id;

            DB::afterCommit(
                static function () use (
                    $bookingId,
                    $shopId
                ): void {
                    try {
                        app(BookingConfirmationService::class)
                            ->send($bookingId, $shopId);
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            );
        }

        return response()->json([
            'message' => $message,
            'applied' => $applied,
            'payment_status' => $paymentStatus,
            'requires_review' => $currentBooking->status
                === 'payment_review',
            'booking' => $currentBooking,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}