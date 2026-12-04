<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DeviceTokens;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(private DeviceTokens $tokens) {}

    /** Screen 0 "Masuk": Google login or try as a guest. */
    public function show(Request $request): Response|RedirectResponse
    {
        if ($request->user() && ! $request->user()->is_guest) {
            return redirect('/');
        }

        return Inertia::render('Welcome');
    }

    /** "Coba dulu tanpa login": make a guest account bound to this device. */
    public function startGuest(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect('/');
        }

        $user = User::create(['is_guest' => true, 'last_active_at' => now()]);
        Auth::login($user);
        $request->session()->regenerate();

        $raw = $this->tokens->issue($user, $request);

        return redirect('/')->with('device_token', $raw);
    }

    /**
     * Cookie gone but localStorage still has the token (e.g. the browser
     * cleared cookies): restore the same account silently.
     */
    public function restore(Request $request): JsonResponse
    {
        $raw = (string) $request->input('token');
        $token = $this->tokens->find($raw);

        if (! $token?->user) {
            return response()->json(['ok' => false], 422);
        }

        if (Auth::id() !== $token->user_id) {
            Auth::login($token->user);
            $request->session()->regenerate();
        }
        $this->tokens->queueCookie($raw, $request);
        $this->tokens->touch($token);

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->tokens->revoke($request->cookie(DeviceTokens::COOKIE));
        $this->tokens->forgetCookie();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk')->with('clear_device_token', true);
    }
}
