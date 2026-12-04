<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Long-lived "this phone" tokens. The raw 256-bit token lives only on the
 * device (httpOnly cookie + a localStorage mirror); the database keeps its
 * SHA-256 hash, so a database leak can't be replayed as a login.
 */
class DeviceTokens
{
    public const COOKIE = 'll_device';

    public const MINUTES = 60 * 24 * 365 * 2; // 2 years

    /** last_seen_at is written at most this often, to spare the free-tier DB. */
    private const TOUCH_EVERY_MINUTES = 60;

    public function issue(User $user, Request $request): string
    {
        $raw = bin2hex(random_bytes(32));

        DeviceToken::create([
            'user_id' => $user->id,
            'token_hash' => self::hash($raw),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'last_seen_at' => now(),
        ]);

        $this->queueCookie($raw, $request);

        return $raw;
    }

    /** Replaces the device's current token (if any) with a fresh one for $user. */
    public function rotate(User $user, Request $request): string
    {
        $this->revoke($request->cookie(self::COOKIE));

        return $this->issue($user, $request);
    }

    public function find(?string $raw): ?DeviceToken
    {
        if (! self::isWellFormed($raw)) {
            return null;
        }

        return DeviceToken::with('user')->where('token_hash', self::hash($raw))->first();
    }

    public function touch(DeviceToken $token): void
    {
        if (! $token->last_seen_at || $token->last_seen_at->lt(now()->subMinutes(self::TOUCH_EVERY_MINUTES))) {
            $token->forceFill(['last_seen_at' => now()])->saveQuietly();
        }
    }

    public function revoke(?string $raw): void
    {
        if (self::isWellFormed($raw)) {
            DeviceToken::where('token_hash', self::hash($raw))->delete();
        }
    }

    public function queueCookie(string $raw, Request $request): void
    {
        Cookie::queue(cookie(
            name: self::COOKIE,
            value: $raw,
            minutes: self::MINUTES,
            path: '/',
            domain: config('session.domain'),
            secure: config('session.secure') ?? $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));
    }

    public function forgetCookie(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE, '/', config('session.domain')));
    }

    public static function hash(string $raw): string
    {
        return hash('sha256', $raw);
    }

    public static function isWellFormed(?string $raw): bool
    {
        return is_string($raw) && preg_match('/^[a-f0-9]{64}$/', $raw) === 1;
    }
}
