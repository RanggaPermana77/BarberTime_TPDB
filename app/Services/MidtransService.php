<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    private function client(): PendingRequest
    {
        if (config('barbertime.payment_driver') !== 'midtrans') {
            throw new RuntimeException(
                'Driver pembayaran Midtrans belum diaktifkan.'
            );
        }

        $serverKey = trim(
            (string) config('barbertime.midtrans_server_key')
        );

        if ($serverKey === '') {
            throw new RuntimeException(
                'Server Key Midtrans belum dikonfigurasi.'
            );
        }

        return Http::acceptJson()
            ->asJson()
            ->withBasicAuth($serverKey, '')
            ->connectTimeout(10)
            ->timeout(30);
    }

    public function createTransaction(array $payload): array
    {
        try {
            $response = $this->client()->post(
                config('barbertime.midtrans_snap_url'),
                $payload
            );
        } catch (ConnectionException $exception) {
            throw new RuntimeException(
                'Koneksi ke Midtrans belum berhasil. Silakan coba kembali.',
                0,
                $exception
            );
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                'Midtrans belum berhasil membuat transaksi. '
                .'Status HTTP: '.$response->status().'.'
            );
        }

        $data = $response->json();

        if (
            ! is_array($data)
            || empty($data['token'])
            || empty($data['redirect_url'])
        ) {
            throw new RuntimeException(
                'Respons pembuatan transaksi Midtrans belum lengkap.'
            );
        }

        return [
            'token' => $data['token'],
            'redirect_url' => $data['redirect_url'],
        ];
    }

    public function transactionStatus(string $orderId): array
    {
        if (trim($orderId) === '') {
            throw new RuntimeException(
                'Kode transaksi pembayaran belum tersedia.'
            );
        }

        $url = rtrim(
            (string) config('barbertime.midtrans_api_url'),
            '/'
        ).'/'.rawurlencode($orderId).'/status';

        try {
            $response = $this->client()->get($url);
        } catch (ConnectionException $exception) {
            throw new RuntimeException(
                'Status pembayaran belum dapat diperiksa. '
                .'Silakan coba kembali.',
                0,
                $exception
            );
        }

        $data = $response->json();

        // Invoice lokal belum tentu sudah dibuatkan
        // transaksi pada Midtrans.
        if (
            is_array($data)
            && (string) ($data['status_code'] ?? '') === '404'
        ) {
            throw new RuntimeException(
                'Transaksi belum ditemukan pada Midtrans.'
            );
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                'Pemeriksaan pembayaran belum berhasil. '
                .'Status HTTP: '.$response->status().'.'
            );
        }

        if (
            ! is_array($data)
            || empty($data['order_id'])
            || empty($data['transaction_status'])
        ) {
            throw new RuntimeException(
                'Respons status pembayaran belum lengkap.'
            );
        }

        return $data;
    }
}