<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * HTTP only: validate input, call the service, shape the output.
 */
final class UsersController extends Controller
{
    public function __construct(private readonly UserService $users)
    {
    }

    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection($this->users->listUsers());
    }

    public function show(int $id): UserResource
    {
        return new UserResource($this->users->getUser($id));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->createUser(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
        );

        return (new UserResource($user))->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
