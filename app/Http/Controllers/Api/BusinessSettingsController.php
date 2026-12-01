<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBusinessSettingsRequest;
use App\Http\Resources\BusinessSettingsResource;
use App\Services\AuthService;
use App\Services\BusinessService;

/**
 * Business settings (/api/installer/business), behind
 * "portal.can:installer,manage-own-business". There is no business id in
 * the URL: it always acts on the signed-in admin's own business.
 */
final class BusinessSettingsController extends Controller
{
    public function __construct(
        private readonly BusinessService $businesses,
        private readonly AuthService $auth,
    ) {
    }

    public function show(): BusinessSettingsResource
    {
        return new BusinessSettingsResource($this->auth->ownBusiness());
    }

    public function update(UpdateBusinessSettingsRequest $request): BusinessSettingsResource
    {
        return new BusinessSettingsResource(
            $this->businesses->changeLeadEmail($this->auth->ownBusiness(), $request->leadEmail()),
        );
    }
}
