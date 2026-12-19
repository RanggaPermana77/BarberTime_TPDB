<?php

namespace App\Services;

use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class BookingConfirmationService
{
    public function send(
        int $bookingId,
        int $shopId
    ): void {
        try {
            /*
             * Transaksi ini terpisah dari transaksi pembayaran.
             * Lock booking mencegah dua proses pengiriman normal
             * mengirim email yang sama secara bersamaan.
             *
             * Tidak menggunakan retry transaksi otomatis karena
             * pengiriman email merupakan efek di luar database.
             */
            DB::transaction(function () use (
                $bookingId,
                $shopId
            ): void {
                /*
                 * Konteks gerai dinyatakan secara eksplisit.
                 * Tidak bergantung pada ShopContext request.
                 */
                $booking = Booking::withoutGlobalScope('shop')
                    ->where('shop_id', $shopId)
                    ->whereKey($bookingId)
                    ->lockForUpdate()
                    ->first();

                if (! $booking) {
                    return;
                }

                if (
                    $booking->status !== 'confirmed'
                    || $booking->payment_status !== 'paid'
                    || $booking->queue_number === null
                    || $booking->email_sent_at !== null
                ) {
                    return;
                }

                try {
                    $booking->load([
                        'shop',
                        'user',
                        'details',
                    ]);

                    $shop = $booking->shop;
                    $customer = $booking->user;

                    if (
                        ! $shop
                        || ! $customer
                        || ! filter_var(
                            $customer->email,
                            FILTER_VALIDATE_EMAIL
                        )
                    ) {
                        throw new RuntimeException(
                            'Data gerai atau email pelanggan belum valid.'
                        );
                    }

                    if (
                        ! $booking->starts_at
                        || ! $booking->ends_at
                        || $booking->details->isEmpty()
                    ) {
                        throw new RuntimeException(
                            'Rincian konfirmasi booking belum lengkap.'
                        );
                    }

                    $confirmation = [
                        'customer_name' => $customer->name,
                        'shop_name' => $shop->name,
                        'shop_address' => $shop->address ?: '-',
                        'code' => $booking->code,
                        'queue_number' => $booking->queue_number,

                        'starts_at' => $booking->starts_at
                            ->copy()
                            ->setTimezone(
                                SlotAvailabilityService::TIMEZONE
                            )
                            ->format('d-m-Y H:i'),

                        'ends_at' => $booking->ends_at
                            ->copy()
                            ->setTimezone(
                                SlotAvailabilityService::TIMEZONE
                            )
                            ->format('d-m-Y H:i'),

                        'total' => (int) $booking->total,

                        'details' => $booking->details
                            ->map(fn ($detail): array => [
                                'service_name' => $detail->service_name,
                                'duration' => (int) $detail->duration,
                                'quantity' => (int) $detail->quantity,
                                'subtotal' => (int) $detail->subtotal,
                            ])
                            ->all(),

                        'booking_url' => url(
                            '/b/'
                            .rawurlencode($shop->slug)
                            .'/booking/'
                            .$booking->id
                        ),
                    ];

                    Mail::to($customer->email)->send(
                        new BookingConfirmationMail(
                            $confirmation
                        )
                    );
                } catch (Throwable $exception) {
                    $booking->forceFill([
                        'email_status' => 'failed',
                    ])->save();

                    report($exception);

                    return;
                }

                $booking->forceFill([
                    'email_status' => 'sent',
                    'email_sent_at' => now(),
                ])->save();
            });
        } catch (Throwable $exception) {
            /*
             * Kegagalan pengiriman atau pencatatan email
             * tidak membatalkan pembayaran yang sudah tersimpan.
             */
            report($exception);
        }
    }
}