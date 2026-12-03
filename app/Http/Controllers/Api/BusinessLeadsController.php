<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\PortalType;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeadResource;
use App\Services\AuthService;
use App\Services\BusinessService;
use App\Services\EnquiryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The leads allocated to a business, newest first, in its details popup on
 * the Installers page (GET /api/management/businesses/{id}/leads), behind
 * "portal.can:management,manage-businesses". The business must be active
 * (404 otherwise).
 */
final class BusinessLeadsController extends Controller
{
    public function __construct(
        private readonly BusinessService $businesses,
        private readonly EnquiryService $enquiries,
        private readonly AuthService $auth,
    ) {
    }

    public function index(string $id): AnonymousResourceCollection
    {
        $business = $this->businesses->activeBusiness($id);

        return LeadResource::collection(
            $this->enquiries->leadsAllocatedTo($this->auth->leadScope(PortalType::Management), $business),
        );
    }
}
