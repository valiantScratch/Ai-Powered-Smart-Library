<?php

use App\Http\Middleware\EnsureUserHasRole;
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
        // Registers `role:admin` / `role:member` as usable route middleware.
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // SSLCommerz posts the member back to us from its own domain, so
        // these requests carry no CSRF token. They are safe to exempt
        // because PaymentController never trusts the posted body - it
        // re-verifies every transaction directly with the gateway.
        //
        // Belt and braces: routes/web.php also strips VerifyCsrfToken from
        // these routes outright (it needs a session, which they don't have).
        // This list keeps them exempt if that ever changes.
        $middleware->validateCsrfTokens(except: [
            'payments/success',
            'payments/fail',
            'payments/cancel',
            'payments/ipn',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
