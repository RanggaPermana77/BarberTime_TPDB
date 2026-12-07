<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
            'csrf' => csrf_token(),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        abort_if(
            $request->user(),
            422,
            'Keluar dari akun saat ini sebelum membuat akun baru.'
        );

        $this->normalizeEmail($request);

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
            ],
            $this->validationMessages(),
            [
                'name' => 'Nama lengkap',
                'email' => 'Email',
                'phone' => 'Nomor telepon',
                'password' => 'Kata sandi',
            ]
        );

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'user' => $user->fresh(),
            'csrf' => csrf_token(),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        abort_if(
            $request->user(),
            422,
            'Kamu sudah masuk. Keluar dahulu untuk berganti akun.'
        );

        $this->normalizeEmail($request);

        $data = $request->validate(
            [
                'email' => 'required|string|email|max:255',
                'password' => 'required|string|max:128',
            ],
            $this->validationMessages(),
            [
                'email' => 'Email',
                'password' => 'Kata sandi',
            ]
        );

        if (! Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
        ])) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi belum sesuai.',
            ]);
        }

        $request->session()->regenerate();

        return response()->json([
            'user' => $request->user(),
            'csrf' => csrf_token(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'user' => null,
            'csrf' => csrf_token(),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user,
            401,
            'Silakan masuk terlebih dahulu.'
        );

        $this->normalizeEmail($request);

        $data = $request->validate(
            [
                'name' => 'required|string|max:255',
                'email' => [
                    'required',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
                'phone' => [
                    'required',
                    'string',
                    'max:25',
                    'regex:/^[+0-9 -]{8,25}$/',
                ],
            ],
            $this->validationMessages(),
            [
                'name' => 'Nama lengkap',
                'email' => 'Email',
                'phone' => 'Nomor telepon',
            ]
        );

        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return response()->json([
            'message' => 'Profil berhasil disimpan.',
            'user' => $user->fresh(),
        ]);
    }

    public function password(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user,
            401,
            'Silakan masuk terlebih dahulu.'
        );

        $data = $request->validate(
            [
                'current_password' => 'required|string|current_password',
                'password' => 'required|string|min:8|max:128|confirmed',
            ],
            $this->validationMessages(),
            [
                'current_password' => 'Kata sandi saat ini',
                'password' => 'Kata sandi baru',
            ]
        );

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
            'csrf' => csrf_token(),
        ]);
    }

    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge([
                'email' => Str::lower(trim($email)),
            ]);
        }
    }

    private function validationMessages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'email' => 'Format email belum valid.',
            'max' => ':attribute maksimal :max karakter.',
            'min' => ':attribute minimal :min karakter.',
            'confirmed' => 'Konfirmasi kata sandi belum sama.',
            'unique' => ':attribute sudah digunakan.',
            'regex' => 'Format :attribute belum valid.',
            'current_password' => 'Kata sandi saat ini belum sesuai.',
        ];
    }
}