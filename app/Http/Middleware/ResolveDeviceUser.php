<?php

namespace App\Http\Middleware;

use App\Services\DeviceTokens;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the user on every request: session first, then the device-token
 * cookie. With neither, the request stays anonymous and protected routes
 * send it to the welcome screen, where "Coba dulu tanpa login" makes a guest
 * (or the page silently restores one from localStorage).
 */
class ResolveDeviceUser
{
    public function __construct(private DeviceTokens $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            $token = $this->tokens->find($request->cookie(DeviceTokens::COOKIE));

            if ($token?->user) {
                Auth::login($token->user);
                $this->tokens->touch($token);
            } elseif ($request->hasCookie(DeviceTokens::COOKIE)) {
                $this->tokens->forgetCookie(); // stale or revoked
            }
        }

        if ($user = Auth::user()) {
            if (! $user->last_active_at || $user->last_active_at->lt(now()->subHour())) {
                $user->forceFill(['last_active_at' => now()])->saveQuietly();
            }
        }

        return $next($request);
    }
}
