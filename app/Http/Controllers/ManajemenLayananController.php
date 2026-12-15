<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Shop;
use App\Services\ShopContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManajemenLayananController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->withOwnerShop(
            $request,
            function (Shop $shop): JsonResponse {
                $services = Service::where('shop_id', $shop->id)
                    ->orderByDesc('id')
                    ->get();

                return response()->json([
                    'shop' => [
                        'id' => $shop->id,
                        'name' => $shop->name,
                        'slug' => $shop->slug,
                    ],
                    'services' => $services,
                ]);
            }
        );
    }

    public function store(Request $request): JsonResponse
    {
        return $this->withOwnerShop(
            $request,
            function (Shop $shop) use ($request): JsonResponse {
                $data = $this->validatedData($request);

                $service = Service::create([
                    'shop_id' => $shop->id,
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'duration' => $data['duration'],
                    'category' => $data['category'],
                    'active' => $data['active'],
                    'sample' => $data['sample'] ?? false,
                ]);

                return response()->json([
                    'message' => 'Layanan berhasil ditambahkan.',
                    'service' => $service->fresh(),
                ], 201);
            }
        );
    }

    public function update(
        Request $request,
        int $serviceId
    ): JsonResponse {
        return $this->withOwnerShop(
            $request,
            function (Shop $shop) use (
                $request,
                $serviceId
            ): JsonResponse {
                $service = Service::where('shop_id', $shop->id)
                    ->whereKey($serviceId)
                    ->firstOrFail();

                $data = $this->validatedData($request);

                $service->fill($data)->save();

                return response()->json([
                    'message' => 'Layanan berhasil diperbarui.',
                    'service' => $service->fresh(),
                ]);
            }
        );
    }

    public function destroy(
        Request $request,
        int $serviceId
    ): JsonResponse {
        return $this->withOwnerShop(
            $request,
            function (Shop $shop) use (
                $serviceId
            ): JsonResponse {
                $service = Service::where('shop_id', $shop->id)
                    ->whereKey($serviceId)
                    ->firstOrFail();

                $service->delete();

                return response()->json([
                    'message' => 'Layanan berhasil dihapus.',
                ]);
            }
        );
    }

    private function validatedData(Request $request): array
    {
        return $request->validate(
            [
                'shop_id' => ['missing'],
                'id' => ['missing'],
                'deleted_at' => ['missing'],

                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'description' => [
                    'required',
                    'string',
                    'max:10000',
                ],

                'price' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:4294967295',
                ],

                'duration' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:4294967295',
                ],

                'category' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'active' => [
                    'required',
                    'boolean',
                ],

                'sample' => [
                    'sometimes',
                    'boolean',
                ],
            ],
            [
                'required' => ':attribute wajib diisi.',
                'string' => ':attribute harus berupa teks.',
                'integer' => ':attribute harus berupa bilangan bulat.',
                'boolean' => ':attribute harus bernilai benar atau salah.',

                'name.max' => 'Nama layanan maksimal 255 karakter.',
                'description.max' => 'Deskripsi maksimal 10.000 karakter.',
                'category.max' => 'Kategori maksimal 255 karakter.',

                'price.min' => 'Harga layanan tidak boleh negatif.',
                'price.max' => 'Harga layanan melebihi batas penyimpanan.',

                'duration.min' => 'Durasi layanan minimal 1 menit.',
                'duration.max' => 'Durasi layanan melebihi batas penyimpanan.',

                'shop_id.missing' => 'Gerai ditentukan dari akun pemilik.',
                'id.missing' => 'ID layanan tidak boleh ditentukan melalui formulir.',
                'deleted_at.missing' => 'Status penghapusan tidak boleh diubah melalui formulir.',
            ],
            [
                'name' => 'Nama layanan',
                'description' => 'Deskripsi',
                'price' => 'Harga layanan',
                'duration' => 'Durasi layanan',
                'category' => 'Kategori',
                'active' => 'Status aktif',
                'sample' => 'Penanda data contoh',
            ]
        );
    }

    private function withOwnerShop(
        Request $request,
        Closure $action
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user && $user->role === 'admin' && $user->shop_id,
            403,
            'Pengelolaan layanan hanya untuk pengelola gerai.'
        );

        $shop = Shop::findOrFail($user->shop_id);

        abort_unless(
            $shop->active(),
            403,
            'Paket gerai tidak aktif. Aktifkan atau perpanjang paket terlebih dahulu.'
        );

        $context = app(ShopContext::class);
        $previousShopId = $context->id;

        try {
            $context->id = (int) $shop->id;

            return $action($shop);
        } finally {
            $context->id = $previousShopId;
        }
    }
}