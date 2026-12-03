<?php

declare(strict_types=1);

use App\Enums\Ability;
use App\Enums\PortalType;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\SessionController;
use App\Http\Controllers\Api\BusinessEmailsController;
use App\Http\Controllers\Api\BusinessesController;
use App\Http\Controllers\Api\BusinessLeadsController;
use App\Http\Controllers\Api\BusinessMembersController;
use App\Http\Controllers\Api\BusinessSettingsController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\CaughtEmailsController;
use App\Http\Controllers\Api\EnquiriesController;
use App\Http\Controllers\Api\LeadNotesController;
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
            // (Management: all, Installer: those assigned to their business).
            Route::get('/leads', [LeadsController::class, 'index'])->defaults('portal', $slug);
            // Email a lead's client: only leads inside the caller's LeadScope.
            Route::post('/leads/{id}/email', [LeadsController::class, 'email'])
                ->whereNumber('id')
                ->middleware('throttle:lead-emails')
                ->defaults('portal', $slug);
            // A lead's status history (details popup): only leads inside the
            // caller's LeadScope, and for installers only while it was theirs.
            Route::get('/leads/{id}/history', [LeadsController::class, 'history'])
                ->whereNumber('id')
                ->defaults('portal', $slug);
            // A lead's notes: read by anyone who sees the lead (installers:
            // only their own business's); added by the installer business.
            Route::get('/leads/{id}/notes', [LeadNotesController::class, 'index'])
                ->whereNumber('id')
                ->defaults('portal', $slug);
            Route::post('/leads/{id}/notes', [LeadNotesController::class, 'store'])
                ->whereNumber('id')
                ->middleware("portal.can:{$slug}," . Ability::AddLeadNotes->value)
                ->defaults('portal', $slug);
            // Edit or delete a note: its author only (LeadNoteService).
            Route::put('/leads/{id}/notes/{noteId}', [LeadNotesController::class, 'update'])
                ->whereNumber(['id', 'noteId'])
                ->middleware("portal.can:{$slug}," . Ability::AddLeadNotes->value)
                ->defaults('portal', $slug);
            Route::delete('/leads/{id}/notes/{noteId}', [LeadNotesController::class, 'destroy'])
                ->whereNumber(['id', 'noteId'])
                ->middleware("portal.can:{$slug}," . Ability::AddLeadNotes->value)
                ->defaults('portal', $slug);
            // Change a lead's status: Management rejects; the installer
            // business moves its leads on. EnquiryService checks the status
            // and the lead against the caller's LeadScope.
            Route::put('/leads/{id}/status', [LeadsController::class, 'updateStatus'])
                ->whereNumber('id')
                ->middleware("portal.can:{$slug}," . Ability::UpdateLeadStatus->value)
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
                    // A listed user's picture (details popup), scope-checked.
                    Route::get('/{id}/avatar', 'avatar')->whereUuid('id')->defaults('portal', $slug);
                });
        });
}

/*
| Assigning leads to installer businesses: Management only.
*/
$management = PortalType::Management->slug();

Route::put("{$management}/leads/{id}/allocation", [LeadsController::class, 'allocate'])
    ->middleware(['auth', "portal:{$management}", "portal.can:{$management}," . Ability::AllocateLeads->value])
    ->whereNumber('id')
    ->defaults('portal', $management);

/*
| Adding, editing and deleting leads: Management only. Installers have no
| such routes at all.
*/
Route::prefix("{$management}/leads")
    ->middleware(['auth', "portal:{$management}", "portal.can:{$management}," . Ability::ManageLeads->value])
    ->controller(LeadsController::class)
    ->group(function () use ($management): void {
        Route::post('/', 'store')->defaults('portal', $management);
        Route::put('/{id}', 'update')->whereNumber('id')->defaults('portal', $management);
        Route::delete('/{id}', 'destroy')->whereNumber('id')->defaults('portal', $management);
    });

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
| The installer's own business (no id in the URL): every installer with a
| business may see it (dashboard card); only its admins may change it
| (Business settings page).
*/
$installer = PortalType::Installer->slug();

Route::prefix("{$installer}/business")
    ->middleware(['auth', "portal:{$installer}"])
    ->controller(BusinessSettingsController::class)
    ->group(function () use ($installer): void {
        Route::get('/', 'show')->middleware("portal.can:{$installer}," . Ability::ViewOwnBusiness->value);
        Route::put('/', 'update')->middleware("portal.can:{$installer}," . Ability::ManageOwnBusiness->value);
        // Emails this business sent to leads' customers (dashboard card).
        Route::get('/emails', [BusinessEmailsController::class, 'index'])
            ->middleware("portal.can:{$installer}," . Ability::ViewOwnBusiness->value);
    });


/*
| Installers page (the businesses): Management Super Admins and Admins. "Delete" archives.
*/
Route::prefix("{$management}/businesses")
    ->middleware(['auth', "portal:{$management}", "portal.can:{$management}," . Ability::ManageBusinesses->value])
    ->controller(BusinessesController::class)
    ->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{id}', 'update')->whereUuid('id');
        Route::delete('/{id}', 'destroy')->whereUuid('id');
        Route::get('/archived', 'archived');
        Route::post('/{id}/restore', 'restore')->whereUuid('id');
    });

/*
| A business's leads (Installers page, its details popup).
*/
Route::get("{$management}/businesses/{id}/leads", [BusinessLeadsController::class, 'index'])
    ->middleware(['auth', "portal:{$management}", "portal.can:{$management}," . Ability::ManageBusinesses->value])
    ->whereUuid('id');

/*
| A business's users (Installers page): add, remove, disable and enable.
*/
Route::prefix("{$management}/businesses/{id}/users")
    ->middleware(['auth', "portal:{$management}", "portal.can:{$management}," . Ability::ManageBusinesses->value])
    ->whereUuid('id')
    ->controller(BusinessMembersController::class)
    ->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::delete('/{userId}', 'destroy')->whereUuid('userId');
        Route::post('/{userId}/disable', 'disable')->whereUuid('userId');
        Route::post('/{userId}/enable', 'enable')->whereUuid('userId');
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
