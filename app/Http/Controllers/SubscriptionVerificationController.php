<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\SubscriptionInvoice;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubscriptionVerificationController extends Controller
{
    public function __invoke(
        Request $request,
        int $invoiceId,
        MidtransService $midtrans
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'admin' && $user->shop_id,
            403,
            'Pemeriksaan pembayaran hanya untuk pemilik gerai.'
        );

        $shop = Shop::findOrFail($user->shop_id);

        $invoice = SubscriptionInvoice::where(
            'shop_id',
            $shop->id
        )
            ->whereKey($invoiceId)
            ->firstOrFail();

        // Invoice yang sudah diterapkan tidak menambah
        // masa aktif untuk kedua kalinya.
        if ($invoice->status === 'paid') {
            return $this->result(
                $shop,
                $invoice,
                false,
                'paid',
                'Pembayaran invoice ini sudah diverifikasi sebelumnya.'
            );
        }

        try {
            // Status diperoleh dari server Midtrans,
            // bukan dari body atau query string browser.
            $remote = $midtrans->transactionStatus($invoice->code);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }

        return DB::transaction(function () use (
            $shop,
            $invoiceId,
            $remote
        ) {
            // Semua proses aktivasi untuk gerai yang sama
            // harus melewati penguncian gerai terlebih dahulu.
            $lockedShop = Shop::whereKey($shop->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedInvoice = SubscriptionInvoice::where(
                'shop_id',
                $lockedShop->id
            )
                ->whereKey($invoiceId)
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa ulang setelah mendapatkan lock.
            // Permintaan lain mungkin sudah menerapkan invoice ini.
            if ($lockedInvoice->status === 'paid') {
                return $this->result(
                    $lockedShop,
                    $lockedInvoice,
                    false,
                    'paid',
                    'Pembayaran invoice ini sudah diverifikasi sebelumnya.'
                );
            }

            abort_unless(
                ($remote['order_id'] ?? null) === $lockedInvoice->code,
                409,
                'Kode transaksi Midtrans tidak sesuai dengan invoice.'
            );

            abort_unless(
                $this->amountMatches(
                    $remote['gross_amount'] ?? null,
                    (int) $lockedInvoice->amount
                ),
                409,
                'Nominal pembayaran tidak sesuai dengan tagihan invoice.'
            );

            // Sebagian respons status Midtrans tidak menyertakan
            // currency. Integrasi ini menggunakan pembayaran IDR.
            // Jika currency dikirim, nilainya wajib IDR.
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
                $terminalStatuses = [
                    'expire' => 'expired',
                    'cancel' => 'cancelled',
                    'deny' => 'failed',
                    'failure' => 'failed',
                ];

                if (isset($terminalStatuses[$status])) {
                    $lockedInvoice->forceFill([
                        'status' => $terminalStatuses[$status],
                    ])->save();
                }

                return $this->result(
                    $lockedShop,
                    $lockedInvoice,
                    false,
                    $status,
                    'Pembayaran belum berhasil tervalidasi. '
                    .'Masa aktif paket tidak ditambahkan.'
                );
            }

            abort_unless(
                (string) ($remote['status_code'] ?? '') === '200'
                && ! empty($remote['transaction_id']),
                409,
                'Informasi keberhasilan pembayaran belum lengkap.'
            );

            $verifiedAt = now();

            // Jika paket masih aktif, periode baru dimulai
            // dari akhir masa aktif yang sekarang.
            // Jika tidak aktif, periode dimulai saat verifikasi.
            $periodStart = $lockedShop->subscription_until
                && $lockedShop->subscription_until->greaterThan($verifiedAt)
                    ? $lockedShop->subscription_until->copy()
                    : $verifiedAt->copy();

            // Contoh: 31 Januari menjadi 28/29 Februari,
            // tanpa melompat ke bulan Maret.
            $periodEnd = $periodStart
                ->copy()
                ->addMonthNoOverflow();

            $lockedInvoice->forceFill([
                'status' => 'paid',
                'paid_at' => $verifiedAt,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
            ])->save();

            $lockedShop->forceFill([
                'subscription_until' => $periodEnd,
            ])->save();

            return $this->result(
                $lockedShop,
                $lockedInvoice,
                true,
                $status,
                'Pembayaran terverifikasi. '
                .'Masa aktif paket berhasil ditambahkan satu bulan.'
            );
        });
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

        // Membandingkan nilai rupiah tanpa pembulatan float.
        // Menerima contoh: 99000, 99000.0, atau 99000.00.
        $pattern = '/^'
            .preg_quote((string) $expected, '/')
            .'(?:\.0{1,2})?$/D';

        return preg_match(
            $pattern,
            (string) $received
        ) === 1;
    }

    private function result(
        Shop $shop,
        SubscriptionInvoice $invoice,
        bool $applied,
        string $paymentStatus,
        string $message
    ): JsonResponse {
        $currentShop = $shop->fresh();

        return response()->json([
            'message' => $message,
            'applied' => $applied,
            'payment_status' => $paymentStatus,
            'active' => $currentShop->active(),
            'shop' => $currentShop,
            'invoice' => $invoice
                ->fresh()
                ->makeHidden(['snap_token']),
        ]);
    }
}