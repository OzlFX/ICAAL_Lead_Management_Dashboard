<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CaughtEmailsController;
use App\Http\Controllers\Api\UsersController;
use Illuminate\Support\Facades\Route;

// Every route here is prefixed with /api (see bootstrap/app.php).

Route::prefix('users')->controller(UsersController::class)->group(function (): void {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::get('/{id}', 'show')->whereNumber('id');
});

Route::prefix('mail/inbox')->controller(CaughtEmailsController::class)->group(function (): void {
    Route::get('/', 'index');
    Route::delete('/', 'destroyAll');
    Route::get('/{id}', 'show')->whereNumber('id');
});
