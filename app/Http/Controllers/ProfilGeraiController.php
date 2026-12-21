<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfilGeraiController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $shop = $this->ownedShop($request);

        return $this->result(
            $shop,
            'Profil gerai berhasil dimuat.'
        );
    }

    public function update(Request $request): JsonResponse
    {
        return DB::transaction(function () use (
            $request
        ): JsonResponse {
            $shop = $this->ownedShop($request, true);

            foreach (['name', 'address'] as $field) {
                $value = $request->input($field);

                if (is_string($value)) {
                    $request->merge([
                        $field => trim($value),
                    ]);
                }
            }

            $data = $request->validate(
                [
                    'name' => [
                        'required',
                        'string',
                        'max:255',
                    ],
                    'address' => [
                        'required',
                        'string',
                        'max:2000',
                    ],
                    'id' => ['missing'],
                    'shop_id' => ['missing'],
                    'user_id' => ['missing'],
                    'slug' => ['missing'],
                    'subscription_until' => ['missing'],
                    'created_at' => ['missing'],
                    'updated_at' => ['missing'],
                ],
                [
                    'required' => ':attribute wajib diisi.',
                    'string' => ':attribute harus berupa teks.',
                    'max' => ':attribute maksimal :max karakter.',
                    'missing' => ':attribute ditentukan oleh sistem.',
                ],
                [
                    'name' => 'Nama gerai',
                    'address' => 'Alamat gerai',
                    'id' => 'ID gerai',
                    'shop_id' => 'ID gerai',
                    'user_id' => 'ID pengguna',
                    'slug' => 'Slug gerai',
                    'subscription_until' => 'Masa aktif paket',
                    'created_at' => 'Waktu pembuatan',
                    'updated_at' => 'Waktu pembaruan',
                ]
            );

            $shop->fill([
                'name' => $data['name'],
                'address' => $data['address'],
            ]);

            $shop->save();

            return $this->result(
                $shop->fresh(),
                'Profil gerai berhasil disimpan.'
            );
        }, 3);
    }

    private function ownedShop(
        Request $request,
        bool $lock = false
    ): Shop {
        $user = $request->user();

        abort_unless(
            $user
                && $user->role === 'admin'
                && $user->shop_id,
            403,
            'Profil gerai hanya tersedia untuk pengelola gerai.'
        );

        /*
         * Gerai selalu berasal dari akun pengelola.
         * Header, parameter, dan atribut gerai pada request
         * tidak menentukan gerai yang diperbarui.
         */
        $query = Shop::query()
            ->whereKey($user->shop_id);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function result(
        Shop $shop,
        string $message
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'shop' => [
                'id' => (int) $shop->id,
                'name' => $shop->name,
                'slug' => $shop->slug,
                'address' => $shop->address,
                'booking_path' => '/b/'
                    .$shop->slug
                    .'/booking',
            ],
            'shop_active' => $shop->active(),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}