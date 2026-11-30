<?php

declare(strict_types=1);

use App\Enums\UserType;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\SessionController;
use App\Http\Controllers\Api\CaughtEmailsController;
use App\Http\Controllers\Api\PortalHomeController;
use Illuminate\Support\Facades\Route;

// Every route here is prefixed with /api and runs with the "web" middleware
// group (session cookie + CSRF), see bootstrap/app.php.

/*
| Authentication: one sign-in for every portal.
*/
Route::prefix('auth')->group(function (): void {
    Route::get('/session', [SessionController::class, 'show']);
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login');
    Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth');

    Route::middleware('throttle:password-reset')->controller(PasswordResetController::class)->group(
        function (): void {
            Route::post('/forgot-password', 'sendLink');
            Route::post('/reset-password', 'reset');
        },
    );
});

/*
| Portals: one route group per user type, e.g. /api/admin/..., /api/client/...
| Only users of that type get in.
*/
foreach (UserType::cases() as $type) {
    Route::prefix($type->value)
        ->middleware(['auth', "user.type:{$type->value}"])
        ->group(function (): void {
            Route::get('/home', [PortalHomeController::class, 'show']);
        });
}

/*
| Local mail catcher inbox (development only).
*/
Route::prefix('mail/inbox')
    ->middleware('mail.inbox')
    ->controller(CaughtEmailsController::class)
    ->group(function (): void {
        Route::get('/', 'index');
        Route::delete('/', 'destroyAll');
        Route::get('/{id}', 'show')->whereNumber('id');
    });
