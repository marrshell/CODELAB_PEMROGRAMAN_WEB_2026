<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth()->guard('api');

        $credentials = $request->only('email', 'password');
        $token = $guard->attempt($credentials);

        if (! $token) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }

        return response()->json([
            'message' => 'Login successfully',
            'user' => $guard->user(),
            'token' => $token,
        ], 200);
    }

    public function me(): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth()->guard('api');

        return response()->json([
            'user' => $guard->user(),
        ], 200);
    }

    public function logout(): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth()->guard('api');
        $guard->logout();

        return response()->json([
            'message' => 'Successfully logged out',
        ], 200);
    }
}
