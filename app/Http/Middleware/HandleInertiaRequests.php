<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatar_url,
                    'is_guest' => $user->is_guest,
                    'has_shopee' => $user->hasShopeeCredentials(),
                ] : null,
            ],
            'flash' => [
                'toast' => fn () => $request->session()->get('toast'),
                // Raw device token, sent once right after it is issued so the
                // page can mirror it into localStorage.
                'device_token' => fn () => $request->session()->get('device_token'),
                'clear_device_token' => fn () => (bool) $request->session()->get('clear_device_token'),
            ],
            'features' => [
                'google' => filled(config('services.google.client_id')),
            ],
        ];
    }
}
