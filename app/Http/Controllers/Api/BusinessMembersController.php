<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddBusinessMemberRequest;
use App\Http\Resources\BusinessMemberResource;
use App\Services\AuthService;
use App\Services\BusinessMemberService;
use App\Services\BusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * A business's users on the Installers page
 * (/api/management/businesses/{id}/users), behind
 * "portal.can:management,manage-businesses". The business must be active
 * (404 otherwise), and BusinessMemberService checks every user id against
 * the manager's BusinessMemberScope.
 */
final class BusinessMembersController extends Controller
{
    public function __construct(
        private readonly BusinessService $businesses,
        private readonly BusinessMemberService $members,
        private readonly AuthService $auth,
    ) {
    }

    /**
     * The business's users (disabled ones included), plus what the Add A
     * User popup offers: the roles, and the accounts with Installer access
     * and no business.
     */
    public function index(string $id): AnonymousResourceCollection
    {
        $scope = $this->auth->businessMemberScope();
        $members = $this->members->membersOf($scope, $this->businesses->activeBusiness($id));

        return BusinessMemberResource::collection($members)
            ->additional(['meta' => BusinessMemberResource::formOptions($scope, $this->members->availableUsers($scope))]);
    }

    public function store(AddBusinessMemberRequest $request, string $id): JsonResponse
    {
        $member = $this->members->addMember(
            $this->auth->businessMemberScope(),
            $this->businesses->activeBusiness($id),
            $request->userId(),
            $request->role(),
        );

        return (new BusinessMemberResource($member))->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * Removes the user from the business (their account stays).
     */
    public function destroy(string $id, string $userId): Response
    {
        $this->members->removeMember($this->auth->businessMemberScope(), $this->businesses->activeBusiness($id), $userId);

        return response()->noContent();
    }

    public function disable(string $id, string $userId): BusinessMemberResource
    {
        return new BusinessMemberResource(
            $this->members->disableMember($this->auth->businessMemberScope(), $this->businesses->activeBusiness($id), $userId),
        );
    }

    public function enable(string $id, string $userId): BusinessMemberResource
    {
        return new BusinessMemberResource(
            $this->members->enableMember($this->auth->businessMemberScope(), $this->businesses->activeBusiness($id), $userId),
        );
    }
}
