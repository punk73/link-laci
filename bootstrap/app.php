<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveDeviceUser;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render terminates TLS at its proxy.
        $middleware->trustProxies(at: '*');

        // Log in from the device-token cookie before auth checks and route
        // model binding (which relies on the owner scope) run.
        $middleware->insertBeforeInGroup('web', SubstituteBindings::class, ResolveDeviceUser::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, ResolveDeviceUser::class);
        $middleware->web(append: [HandleInertiaRequests::class]);

        $middleware->redirectGuestsTo('/masuk');
        $middleware->preventRequestForgery(except: ['internal/maintenance']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
