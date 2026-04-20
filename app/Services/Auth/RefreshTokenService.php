<?php

namespace App\Services\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cookie\QueueingFactory as CookieFactory;
use Symfony\Component\HttpFoundation\Cookie;

class RefreshTokenService
{
    public const COOKIE_NAME = 'ems_refresh_token';

    public function __construct(private readonly CookieFactory $cookieFactory)
    {
    }

    public function issue(User $user, bool $remember = false): array
    {
        $token = \Illuminate\Support\Str::random(80);
        $expiresAt = $remember ? now()->addDays(30) : now()->addDays(7);

        RefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $token,
            'expires_at' => $expiresAt,
        ];
    }

    public function findValidToken(?string $rawToken): ?RefreshToken
    {
        if (! $rawToken) {
            return null;
        }

        return RefreshToken::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $rawToken))
            ->where('expires_at', '>', now())
            ->first();
    }

    public function revokeByRawToken(?string $rawToken): void
    {
        if (! $rawToken) {
            return;
        }

        RefreshToken::query()
            ->where('token_hash', hash('sha256', $rawToken))
            ->delete();
    }

    public function makeCookie(string $token, CarbonInterface $expiresAt): Cookie
    {
        return $this->cookieFactory->make(
            self::COOKIE_NAME,
            $token,
            max(1, now()->diffInMinutes($expiresAt)),
            '/',
            null,
            request()->isSecure(),
            true,
            false,
            'lax'
        );
    }
}
