<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\TrackVisit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // akun yang dinonaktifkan Admin langsung keluar dari sesi
        $middleware->web(append: [EnsureUserIsActive::class, TrackVisit::class]);
        // webhook payment gateway dipanggil server pihak ketiga (tanpa token CSRF)
        $middleware->validateCsrfTokens(except: ['pembayaran/webhook', 'track/search']);
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*', 'admin/api/*', 'pembayaran/webhook') || $request->expectsJson(),
        );
    })->create();
