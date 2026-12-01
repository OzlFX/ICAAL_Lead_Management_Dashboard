<?php

declare(strict_types=1);

use App\Enums\Ability;
use App\Enums\PortalType;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\SessionController;
use App\Http\Controllers\Api\BusinessesController;
use App\Http\Controllers\Api\BusinessSettingsController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\CaughtEmailsController;
use App\Http\Controllers\Api\EnquiriesController;
use App\Http\Controllers\Api\LeadsController;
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
| Public enquiry form: no sign-in. Submitting is rate-limited per IP.
*/
Route::prefix('enquiries')->controller(EnquiriesController::class)->group(function (): void {
    Route::get('/options', 'options');
    Route::post('/', 'store')->middleware('throttle:enquiries');
});

/*
| Portals: one route group per portal, e.g. /api/management/..., /api/installer/...
| Only users with a user_permissions row for that portal get in. Pages for
| some roles only add "portal.can:{portal},{ability}" (App\Enums\Ability);
| the services then check every record against the caller's scope.
*/
foreach (PortalType::cases() as $portal) {
    $slug = $portal->slug();

    Route::prefix($slug)
        ->middleware(['auth', "portal:{$slug}"])
        ->group(function () use ($slug): void {
            Route::get('/home', [PortalHomeController::class, 'show']);

            // Leads page: everyone in the portal; LeadScope filters the rows
            // (Management: all, Installer: their business's type).
            Route::get('/leads', [LeadsController::class, 'index'])->defaults('portal', $slug);
            // Email a lead's client: only leads inside the caller's LeadScope.
            Route::post('/leads/{id}/email', [LeadsController::class, 'email'])
                ->whereNumber('id')
                ->middleware('throttle:lead-emails')
                ->defaults('portal', $slug);

            // Users page. Management: Super Admins + Admins; Installer: Admins
            // (their own business only, enforced by UserManagementScope).
            Route::prefix('users')
                ->middleware("portal.can:{$slug}," . Ability::ManageUsers->value)
                ->controller(UsersController::class)
                ->group(function () use ($slug): void {
                    Route::get('/', 'index')->defaults('portal', $slug);
                    Route::post('/', 'store')->defaults('portal', $slug);
                    Route::put('/{id}', 'update')->whereUuid('id')->defaults('portal', $slug);
                    Route::delete('/{id}', 'destroy')->whereUuid('id')->defaults('portal', $slug);
                });
        });
}

/*
| The signed-in user's own profile: details and picture. No user id in any URL.
*/
Route::prefix('profile')->middleware('auth')->controller(ProfileController::class)->group(function (): void {
    Route::put('/', 'update');
    Route::get('/avatar', 'avatar');
    Route::post('/avatar', 'uploadAvatar');
    Route::delete('/avatar', 'removeAvatar');
});

/*
| Business settings: an Installer admin's own business (no id in the URL).
*/
$installer = PortalType::Installer->slug();

Route::prefix("{$installer}/business")
    ->middleware(['auth', "portal:{$installer}", "portal.can:{$installer}," . Ability::ManageOwnBusiness->value])
    ->controller(BusinessSettingsController::class)
    ->group(function (): void {
        Route::get('/', 'show');
        Route::put('/', 'update');
    });

/*
| Businesses page: Management Super Admins only.
*/
$management = PortalType::Management->slug();

Route::prefix("{$management}/businesses")
    ->middleware(['auth', "portal:{$management}", "portal.can:{$management}," . Ability::ManageBusinesses->value])
    ->controller(BusinessesController::class)
    ->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{id}', 'update')->whereUuid('id');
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
