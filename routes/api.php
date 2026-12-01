<?php

declare(strict_types=1);

use App\Enums\PortalType;
use App\Enums\RoleType;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\SessionController;
use App\Http\Controllers\Api\CaughtEmailsController;
use App\Http\Controllers\Api\PortalHomeController;
use App\Http\Controllers\Api\UsersController;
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
| Portals: one route group per portal, e.g. /api/management/..., /api/installer/...
| Only users with a user_permissions row for that portal get in.
*/
foreach (PortalType::cases() as $portal) {
    Route::prefix($portal->slug())
        ->middleware(['auth', "portal:{$portal->slug()}"])
        ->group(function (): void {
            Route::get('/home', [PortalHomeController::class, 'show']);
        });
}

/*
| User management: /api/management/users/... Management Super Admins only
| (the role is checked in the Management portal; no other portal has it).
*/
$management = PortalType::Management->slug();

Route::prefix("{$management}/users")
    ->middleware(['auth', "portal:{$management}", "portal.role:{$management}," . RoleType::SuperAdmin->slug()])
    ->controller(UsersController::class)
    ->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{id}/access', 'updateAccess')->whereUuid('id');
        Route::delete('/{id}', 'destroy')->whereUuid('id');
    });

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
