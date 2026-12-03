<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Ability;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBusinessSettingsRequest;
use App\Http\Resources\BusinessSettingsResource;
use App\Services\AuthService;
use App\Services\BusinessService;

/**
 * The installer's own business (/api/installer/business). There is no
 * business id in the URL: it always acts on the signed-in user's own
 * business. Reading it needs "view-own-business" (every installer with a
 * business: the dashboard's business card); changing it needs
 * "manage-own-business" (their admins: the Business settings page).
 */
final class BusinessSettingsController extends Controller
{
    public function __construct(
        private readonly BusinessService $businesses,
        private readonly AuthService $auth,
    ) {
    }

    /**
     * Every installer with a business may see its details (dashboard card);
     * the route checks "view-own-business".
     */
    public function show(): BusinessSettingsResource
    {
        return new BusinessSettingsResource($this->auth->ownBusiness(Ability::ViewOwnBusiness));
    }

    public function update(UpdateBusinessSettingsRequest $request): BusinessSettingsResource
    {
        return new BusinessSettingsResource(
            $this->businesses->changeLeadEmail($this->auth->ownBusiness(), $request->leadEmail()),
        );
    }
}
