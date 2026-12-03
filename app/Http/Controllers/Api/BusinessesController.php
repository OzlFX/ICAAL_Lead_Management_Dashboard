<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\PortalType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListBusinessesRequest;
use App\Http\Requests\SaveBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Http\Resources\HomeImprovementResource;
use App\Services\AuthService;
use App\Services\BusinessService;
use App\Services\HomeImprovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The Installers page API (/api/management/businesses), behind
 * "portal.can:management,manage-businesses": Management Super Admins and
 * Admins. Lists, adds, edits, archives ("Delete") and restores businesses.
 * Archived ones are listed only by archived() and give 404 everywhere else.
 */
final class BusinessesController extends Controller
{
    public function __construct(
        private readonly BusinessService $businesses,
        private readonly HomeImprovementService $homeImprovements,
        private readonly AuthService $auth,
    ) {
    }

    /**
     * Every active business by name (?limit= for just the first few), plus
     * the types a business can have (for the popup).
     */
    public function index(ListBusinessesRequest $request): AnonymousResourceCollection
    {
        return BusinessResource::collection($this->businesses->listBusinesses($request->limit()))
            ->additional(['meta' => ['types' => HomeImprovementResource::collection($this->homeImprovements->all())]]);
    }

    /**
     * Every archived business, most recently archived first.
     */
    public function archived(): AnonymousResourceCollection
    {
        return BusinessResource::collection($this->businesses->listArchivedBusinesses());
    }

    /**
     * Brings an archived business back (404 if it isn't archived).
     */
    public function restore(string $id): BusinessResource
    {
        return new BusinessResource($this->businesses->restoreBusiness($id));
    }

    public function store(SaveBusinessRequest $request): JsonResponse
    {
        return (new BusinessResource($this->businesses->createBusiness($request->details())))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function update(SaveBusinessRequest $request, string $id): BusinessResource
    {
        return new BusinessResource($this->businesses->updateBusiness($id, $request->details()));
    }

    /**
     * "Delete": archives the business, unassigns its leads and archives its
     * accounts. Says how many of each, for the page's message.
     */
    public function destroy(string $id): JsonResponse
    {
        $result = $this->businesses->archiveBusiness($id, $this->auth->leadScope(PortalType::Management));

        return new JsonResponse(['data' => [
            'unassignedLeads' => $result['leads'],
            'archivedAccounts' => $result['archived'],
            'removedAccess' => $result['accessRemoved'],
        ]]);
    }
}
