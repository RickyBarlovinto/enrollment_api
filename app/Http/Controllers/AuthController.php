<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auth\RefreshTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private readonly RefreshTokenService $refreshTokenService,
    ) {
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(fn () => User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
        ]));

        $accessToken = $this->createSanctumAccessToken($user, false);
        $refreshToken = $this->refreshTokenService->issue($user);

        return $this->authenticatedResponse($user, $accessToken, $refreshToken, 'Registration successful.');
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        $remember = (bool) ($validated['remember'] ?? false);
        $accessToken = $this->createSanctumAccessToken($user, $remember);
        $refreshToken = $this->refreshTokenService->issue($user, $remember);

        return $this->authenticatedResponse($user, $accessToken, $refreshToken, 'Login successful.');
    }

    public function refresh(Request $request): JsonResponse
    {
        $rawToken = $request->cookie(RefreshTokenService::COOKIE_NAME) ?? $request->string('refresh_token')->toString();
        $record = $this->refreshTokenService->findValidToken($rawToken);

        if (! $record) {
            return response()->json([
                'message' => 'Refresh token is invalid or expired.',
            ], 401)->withoutCookie(cookie()->forget(RefreshTokenService::COOKIE_NAME));
        }

        $user = $record->user;
        $remember = $record->expires_at->diffInDays(now()) > 7;

        $this->refreshTokenService->revokeByRawToken($rawToken);

        $accessToken = $this->createSanctumAccessToken($user, $remember);
        $refreshToken = $this->refreshTokenService->issue($user, $remember);

        return $this->authenticatedResponse($user, $accessToken, $refreshToken, 'Token refreshed.');
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Authenticated user loaded.',
            'data' => ['user' => $request->user()],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $rawToken = $request->cookie(RefreshTokenService::COOKIE_NAME) ?? $request->string('refresh_token')->toString();

        if ($rawToken !== '') {
            $this->refreshTokenService->revokeByRawToken($rawToken);
        }

        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ])->withoutCookie(cookie()->forget(RefreshTokenService::COOKIE_NAME));
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->where('email', $validated['email'])->firstOrFail();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $user->refreshTokens()->delete();

        return response()->json([
            'message' => 'Password updated successfully. You can now log in with your new password.',
        ]);
    }

    private function authenticatedResponse(User $user, array $accessToken, array $refreshToken, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => [
                'user' => $user,
                'access_token' => $accessToken['plain_text_token'],
                'token_type' => 'Bearer',
                'access_token_expires_at' => null,
                'refresh_token' => $refreshToken['token'],
                'refresh_token_expires_at' => $refreshToken['expires_at']->toIso8601String(),
            ],
        ])->withCookie($this->refreshTokenService->makeCookie($refreshToken['token'], $refreshToken['expires_at']));
    }

    private function createSanctumAccessToken(User $user, bool $remember): array
    {
        $tokenName = $remember ? 'remembered-session' : 'session';
        $plainTextToken = $user->createToken($tokenName)->plainTextToken;

        return [
            'plain_text_token' => $plainTextToken,
        ];
    }
}
