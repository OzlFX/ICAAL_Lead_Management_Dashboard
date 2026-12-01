<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Entities\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserAccessRequest;
use App\Http\Resources\UserAccountResource;
use App\Services\AuthService;
use App\Services\UserService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * User management (add, remove, set portal access and roles). Routes live
 * under /api/management/users behind "portal.role:management,super-admin",
 * so only Management Super Admins get here.
 */
final class UsersController extends Controller
{
    public function __construct(
        private readonly UserService $users,
        private readonly AuthService $auth,
    ) {
    }

    public function index(): AnonymousResourceCollection
    {
        return UserAccountResource::collection($this->users->listUsers())
            ->additional(['meta' => UserAccountResource::accessOptions()]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $account = $this->users->inviteUser($request->string('email')->toString(), $request->portalAccess());

        return (new UserAccountResource($account))->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function updateAccess(UpdateUserAccessRequest $request, string $id): UserAccountResource
    {
        return new UserAccountResource($this->users->setAccess($this->actor(), $id, $request->portalAccess()));
    }

    public function destroy(string $id): Response
    {
        $this->users->removeUser($this->actor(), $id);

        return response()->noContent();
    }

    private function actor(): User
    {
        return $this->auth->currentUser() ?? throw new AuthenticationException();
    }
}
