<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Http\Resources\HomeImprovementResource;
use App\Services\BusinessService;
use App\Services\HomeImprovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The Businesses page API (/api/management/businesses), behind
 * "portal.can:management,manage-businesses": Management Super Admins only.
 */
final class BusinessesController extends Controller
{
    public function __construct(
        private readonly BusinessService $businesses,
        private readonly HomeImprovementService $homeImprovements,
    ) {
    }

    /**
     * Every business, plus the types a business can have (for the popup).
     */
    public function index(): AnonymousResourceCollection
    {
        return BusinessResource::collection($this->businesses->listBusinesses())
            ->additional(['meta' => ['types' => HomeImprovementResource::collection($this->homeImprovements->all())]]);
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
}
