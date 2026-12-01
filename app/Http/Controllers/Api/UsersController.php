<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Auth\UserManagementScope;
use App\Enums\PortalType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveUserRequest;
use App\Http\Resources\UserAccountResource;
use App\Services\AuthService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * The Users page API, registered once per portal (/api/{portal}/users)
 * behind "portal.can:{portal},manage-users". The route's "portal" default
 * selects the manager's scope; UserService checks every record against it.
 */
final class UsersController extends Controller
{
    public function __construct(
        private readonly UserService $users,
        private readonly AuthService $auth,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $scope = $this->scope($request);

        return UserAccountResource::collection($this->users->listUsers($scope))
            ->additional(['meta' => UserAccountResource::formOptions($scope, $this->users->assignableBusinesses($scope))]);
    }

    public function store(SaveUserRequest $request): JsonResponse
    {
        $user = $this->users->inviteUser($this->scope($request), $request->details());

        return (new UserAccountResource($user))->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function update(SaveUserRequest $request, string $id): UserAccountResource
    {
        return new UserAccountResource($this->users->updateUser($this->scope($request), $id, $request->details()));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->users->removeUser($this->scope($request), $id);

        return response()->noContent();
    }

    /**
     * The signed-in manager's scope in the portal this route belongs to.
     */
    private function scope(Request $request): UserManagementScope
    {
        $slug = (string) $request->route('portal');

        return $this->auth->userManagementScope(
            PortalType::fromSlug($slug) ?? throw new InvalidArgumentException("Unknown portal \"{$slug}\"."),
        );
    }
}
