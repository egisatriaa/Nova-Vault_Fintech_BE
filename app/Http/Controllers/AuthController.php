<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $user = $this->authService->register($request->validated());
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Pendaftaran berhasil',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'account_number' => $user->account_number,
                        'full_name' => $user->full_name,
                        'username' => $user->username,
                        'email' => $user->email,
                    ],
                ],
            ], 201)->cookie('auth_token', $token, 60 * 24 * 7, '/', null, false, true); // 7 days, HttpOnly = true
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Pendaftaran gagal: '.$e->getMessage(),
            ], 500);
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->verifyCredentials($request->email, $request->password);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'account_number' => $user->account_number,
                    'full_name' => $user->full_name,
                    'username' => $user->username,
                ],
            ],
        ], 200)->cookie('auth_token', $token, 60 * 24 * 7, '/', null, false, true); // HttpOnly Cookie
    }

    public function logout(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar',
        ], 200)->withoutCookie('auth_token');
    }
}
