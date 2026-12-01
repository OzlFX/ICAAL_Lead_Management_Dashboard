<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureMailInboxEnabled;
use App\Http\Middleware\EnsurePortalAbility;
use App\Http\Middleware\EnsurePortalAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        // The JSON API is called by our own Vue app on the same origin, so it
        // uses the "web" group: session-cookie auth plus CSRF protection.
        then: static function (): void {
            Route::middleware('web')
                ->prefix('api')
                ->group(base_path('routes/api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'portal' => EnsurePortalAccess::class,
            'portal.can' => EnsurePortalAbility::class,
            'mail.inbox' => EnsureMailInboxEnabled::class,
        ]);

        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
