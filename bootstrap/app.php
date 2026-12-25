<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(AddSecurityHeaders::class);

        // Webhook tidak mengirim token CSRF. Midtrans: status dicek ulang ke API-nya; Lalamove: signature diverifikasi.
        $middleware->validateCsrfTokens(except: ['midtrans/notification', 'lalamove/webhook']);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Admin/owner yang sudah login dan membuka /login diarahkan ke dashboard-nya.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->dashboardUrl());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
