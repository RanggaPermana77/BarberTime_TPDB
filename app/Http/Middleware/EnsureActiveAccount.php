<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $message = null;

        if (! $user->is_active) {
            $message = 'Akun ini dinonaktifkan. Hubungi pengelola.';
        } elseif (! in_array(
            $user->role,
            ['customer', 'admin'],
            true
        )) {
            $message = 'Peran akun tidak memiliki akses ke aplikasi.';
        } elseif ($user->role === 'admin') {
            $hasShop = $user->shop_id !== null
                && Shop::whereKey($user->shop_id)->exists();

            if (! $hasShop) {
                $message = 'Akun pengelola belum terhubung dengan gerai yang valid.';
            }
        }

        if ($message === null) {
            return $next($request);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => $message,
            'user' => null,
            'csrf' => csrf_token(),
            'redirect_to' => '/masuk',
        ], 401);
    }
}