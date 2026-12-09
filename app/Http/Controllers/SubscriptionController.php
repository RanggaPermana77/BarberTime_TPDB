<?php

namespace App\Http\Controllers;

use App\Models\OperationalSchedule;
use App\Models\Shop;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\ShopContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SubscriptionController extends Controller
{
    public function plans(): JsonResponse
    {
        return response()->json([
            'price' => (int) config('barbertime.subscription_price', 99000),
            'demo' => $this->demoEnabled(),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        abort_if(
            $request->user(),
            422,
            'Keluar dari akun saat ini sebelum mendaftarkan owner baru.'
        );

        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge([
                'email' => Str::lower(trim($email)),
            ]);
        }

        $data = $request->validate(
            [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email',
                'phone' => [
                    'required',
                    'string',
                    'max:25',
                    'regex:/^[+0-9 -]{8,25}$/',
                ],
                'password' => 'required|string|min:8|max:128|confirmed',
                'shop_name' => 'required|string|max:255',
                'address' => 'required|string|max:1000',
                'slug' => [
                    'required',
                    'string',
                    'max:60',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    'unique:shops,slug',
                ],
                'terms' => 'accepted',
            ],
            [
                'required' => ':attribute wajib diisi.',
                'string' => ':attribute harus berupa teks.',
                'email' => 'Format email belum valid.',
                'max' => ':attribute maksimal :max karakter.',
                'min' => ':attribute minimal :min karakter.',
                'unique' => ':attribute sudah digunakan.',
                'confirmed' => 'Konfirmasi kata sandi belum sama.',
                'phone.regex' => 'Format nomor WhatsApp belum valid.',
                'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung di antara kata.',
                'accepted' => 'Kamu harus menyetujui ketentuan penggunaan.',
            ],
            [
                'name' => 'Nama pemilik',
                'email' => 'Email pemilik',
                'phone' => 'Nomor WhatsApp',
                'password' => 'Kata sandi',
                'shop_name' => 'Nama barbershop',
                'address' => 'Alamat gerai',
                'slug' => 'Alamat link gerai',
                'terms' => 'Ketentuan penggunaan',
            ]
        );

        $context = app(ShopContext::class);
        $previousShopId = $context->id;

        try {
            [$user, $shop, $invoice] = DB::transaction(
                function () use ($data, $context) {
                    $shop = Shop::create([
                        'name' => $data['shop_name'],
                        'slug' => $data['slug'],
                        'address' => $data['address'],
                        'subscription_until' => null,
                    ]);

                    $context->id = $shop->id;

                    $user = User::create([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'password' => $data['password'],
                    ]);

                    $user->forceFill([
                        'role' => 'admin',
                        'shop_id' => $shop->id,
                    ])->save();

                    foreach (range(1, 7) as $weekday) {
                        OperationalSchedule::create([
                            'shop_id' => $shop->id,
                            'weekday' => $weekday,
                            'opens_at' => '09:00',
                            'closes_at' => '18:00',
                            'capacity' => 1,
                            'is_open' => false,
                        ]);
                    }

                    $invoice = SubscriptionInvoice::create([
                        'shop_id' => $shop->id,
                        'code' => 'SUB-'.Str::upper(Str::random(16)),
                        'amount' => (int) config(
                            'barbertime.subscription_price',
                            99000
                        ),
                        'status' => 'pending',
                        'expires_at' => now()->addMinutes(30),
                    ]);

                    return [$user, $shop, $invoice];
                }
            );
        } finally {
            $context->id = $previousShopId;
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'user' => $user->fresh(),
            'shop' => $shop,
            'invoice' => $invoice->fresh(),
            'csrf' => csrf_token(),
        ], 201);
    }

    public function current(Request $request): JsonResponse
    {
        $shop = $this->ownerShop($request);

        $invoices = SubscriptionInvoice::where(
            'shop_id',
            $shop->id
        )
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'shop' => $shop,
            'active' => $shop->active(),
            'invoices' => $invoices,
            'price' => (int) config('barbertime.subscription_price', 99000),
            'demo' => $this->demoEnabled(),
        ]);
    }

    public function createInvoice(Request $request): JsonResponse
    {
        $shop = $this->ownerShop($request);

        $invoice = DB::transaction(function () use ($shop) {
            // Mengurutkan permintaan pembuatan invoice
            // untuk gerai yang sama.
            Shop::whereKey($shop->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = SubscriptionInvoice::where(
                'shop_id',
                $shop->id
            )
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $amount = (int) config(
                'barbertime.subscription_price',
                99000
            );

            abort_unless(
                $amount > 0,
                422,
                'Harga paket belum dikonfigurasi dengan benar.'
            );

            return SubscriptionInvoice::create([
                'shop_id' => $shop->id,
                'code' => 'SUB-'.Str::upper(Str::random(16)),
                'amount' => $amount,
                'status' => 'pending',
                'expires_at' => now()->addMinutes(30),
            ]);
        });

        return response()->json([
            'message' => 'Invoice pembayaran siap digunakan.',
            'invoice' => $invoice,
        ]);
    }

    public function payment(
        Request $request,
        int $invoiceId,
        MidtransService $midtrans
    ): JsonResponse {
        $shop = $this->ownerShop($request);

        try {
            $result = DB::transaction(function () use (
                $request,
                $shop,
                $invoiceId,
                $midtrans
            ) {
                Shop::whereKey($shop->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Pembatasan shop_id wajib dilakukan di backend.
                $invoice = SubscriptionInvoice::where(
                    'shop_id',
                    $shop->id
                )
                    ->whereKey($invoiceId)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $invoice->status === 'pending',
                    409,
                    'Invoice ini tidak sedang menunggu pembayaran.'
                );

                abort_if(
                    ! $invoice->expires_at
                    || $invoice->expires_at->lessThanOrEqualTo(now()),
                    409,
                    'Batas pembayaran invoice sudah terlewati. Siapkan invoice baru.'
                );

                abort_unless(
                    (int) $invoice->amount > 0,
                    422,
                    'Jumlah tagihan invoice tidak valid.'
                );

                // Permintaan ulang menggunakan token yang sudah tersimpan.
                if ($invoice->snap_token) {
                    return [
                        'invoice' => $invoice,
                        'redirect_url' =>
                            'https://app.sandbox.midtrans.com/snap/v2/vtweb/'
                            .rawurlencode($invoice->snap_token),
                    ];
                }

                $user = $request->user();

                $transaction = $midtrans->createTransaction([
                    'transaction_details' => [
                        'order_id' => $invoice->code,
                        'gross_amount' => (int) $invoice->amount,
                    ],
                    'item_details' => [
                        [
                            'id' => 'BARBERTIME-GERAI',
                            'price' => (int) $invoice->amount,
                            'quantity' => 1,
                            'name' => 'Paket Gerai BarberTime 1 Bulan',
                        ],
                    ],
                    'customer_details' => [
                        'first_name' => Str::limit(
                            $user->name,
                            50,
                            ''
                        ),
                        'email' => $user->email,
                        'phone' => $user->phone,
                    ],
                    'credit_card' => [
                        'secure' => true,
                    ],
                    'expiry' => [
                        'start_time' => $invoice->expires_at
                            ->copy()
                            ->subMinutes(30)
                            ->format('Y-m-d H:i:s O'),
                        'unit' => 'minutes',
                        'duration' => 30,
                    ],
                ]);

                $invoice->forceFill([
                    'snap_token' => $transaction['token'],
                ])->save();

                return [
                    'invoice' => $invoice->fresh(),
                    'redirect_url' => $transaction['redirect_url'],
                ];
            });
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }

        return response()->json([
            'message' => 'Transaksi pembayaran Sandbox berhasil disiapkan.',
            'invoice' => $result['invoice'],
            'redirect_url' => $result['redirect_url'],
        ]);
    }

    private function ownerShop(Request $request): Shop
    {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'admin' && $user->shop_id,
            403,
            'Halaman langganan hanya untuk pengelola gerai.'
        );

        return Shop::findOrFail($user->shop_id);
    }

    private function demoEnabled(): bool
    {
        return config('barbertime.payment_driver') === 'demo'
            && app()->environment(['local', 'testing']);
    }
}