<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use App\Models\Shop;
use App\Services\ShopContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(ShopContext::class);
        $context->id = null;

        try {
            if ($request->is('api/payments/midtrans/callback')) {
                $booking = Booking::withoutGlobalScope('shop')
                    ->where('code', $request->input('order_id'))
                    ->first();

                $context->id = $booking?->shop_id;
            } else {
                $slug = $request->header('X-BarberTime-Shop');

                if ($slug !== null) {
                    $shop = Shop::where('slug', $slug)->firstOrFail();
                } elseif ($request->user()?->shop_id !== null) {
                    $shop = Shop::findOrFail(
                        $request->user()->shop_id
                    );
                } else {
                    $shop = Shop::where('slug', 'barbertime')
                        ->firstOrFail();
                }

                $context->id = $shop->id;
                $request->attributes->set('shop', $shop);
            }

            return $next($request);
        } finally {
            $context->id = null;
        }
    }
}