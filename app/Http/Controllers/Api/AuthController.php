<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(6)],
            'bio' => ['nullable', 'string', 'max:300'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk dengan akun Anda.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'bio' => $validated['bio'] ?? 'Kurator cerita di FlipPlay.',
        ]);

        $token = auth('api')->login($user);

        return $this->respondWithToken($token, $user, 'Registrasi berhasil. Token JWT telah diterbitkan.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Email atau kata sandi salah.',
            ], 401);
        }

        /** @var User $user */
        $user = auth('api')->user();

        return $this->respondWithToken($token, $user, 'Login berhasil.');
    }

    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $payload = auth('api')->payload();

        return response()->json([
            'user' => $user->loadCount('stories'),
            'token_meta' => [
                'subject' => $payload->get('sub'),
                'issued_at' => $payload->get('iat'),
                'expires_at' => $payload->get('exp'),
                'jwt_id' => $payload->get('jti'),
                'algorithm' => config('jwt.algo', 'HS256'),
            ],
        ]);
    }

    public function refresh(): JsonResponse
    {
        $newToken = auth('api')->refresh();
        /** @var User $user */
        $user = auth('api')->user();

        return $this->respondWithToken($newToken, $user, 'Token JWT berhasil diperbarui.');
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'Logout berhasil. Token JWT telah dinonaktifkan.',
        ]);
    }

    protected function respondWithToken(string $token, User $user, string $message, int $status = 200): JsonResponse
    {
        $ttlMinutes = (int) auth('api')->factory()->getTTL();

        return response()->json([
            'message' => $message,
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $ttlMinutes * 60,
            'user' => $user->loadCount('stories'),
        ], $status);
    }
}
