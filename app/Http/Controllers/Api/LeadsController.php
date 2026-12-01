<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\PortalType;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeadResource;
use App\Services\AuthService;
use App\Services\EnquiryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

/**
 * The Leads page API, registered once per portal (/api/{portal}/leads). The
 * signed-in user's LeadScope decides, on the server, which enquiries are
 * returned: Management sees all, an installer business sees its type's.
 */
final class LeadsController extends Controller
{
    public function __construct(
        private readonly EnquiryService $enquiries,
        private readonly AuthService $auth,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $slug = (string) $request->route('portal');
        $scope = $this->auth->leadScope(
            PortalType::fromSlug($slug) ?? throw new InvalidArgumentException("Unknown portal \"{$slug}\"."),
        );

        return LeadResource::collection($this->enquiries->leadsFor($scope))->additional(['meta' => [
            'seesEverything' => $scope->seesEverything(),
            'business' => $scope->business?->getName(),
            'homeImprovement' => $scope->homeImprovement()?->getName(),
        ]]);
    }
}
