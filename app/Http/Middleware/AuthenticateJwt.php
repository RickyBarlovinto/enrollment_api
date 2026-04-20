<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\JwtService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateJwt
{
    public function __construct(private readonly JwtService $jwtService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->unauthorized('Access token is missing.');
        }

        $payload = $this->jwtService->decode($token);

        if (! $payload || ! isset($payload['sub'])) {
            return $this->unauthorized('Access token is invalid or expired.');
        }

        $user = User::query()->find($payload['sub']);

        if (! $user) {
            return $this->unauthorized('Authenticated user no longer exists.');
        }

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('jwt_payload', $payload);

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], 401);
    }
}
