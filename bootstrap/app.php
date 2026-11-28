<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->authenticateSessions();
        // Endpoint webhook Midtrans harus dapat menerima POST dari server Midtrans.
        // Keamanannya diverifikasi menggunakan signature_key di masing-masing controller.
        $middleware->validateCsrfTokens(except: [
            'midtrans/callback',
            'midtrans/callback-bn',
            'midtrans/callback-rab',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
