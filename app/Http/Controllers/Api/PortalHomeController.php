<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthSessionResource;
use App\Services\AuthService;

/**
 * Data for a portal's Home page. Routes are registered once per portal and
 * guarded by the "portal" middleware, so a user only reaches the portals
 * they have a permission for.
 */
final class PortalHomeController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function show(): AuthSessionResource
    {
        return new AuthSessionResource($this->auth->currentSession());
    }
}
