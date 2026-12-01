<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\AuthSessionResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Single sign-in for every portal: log in, log out, and "who am I".
 */
final class SessionController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    /**
     * Current session. Guests get {"data": null} rather than a 401, so the
     * app can check on load without an error.
     */
    public function show(): JsonResponse|AuthSessionResource
    {
        $session = $this->auth->currentSession();

        return $session === null
            ? new JsonResponse(['data' => null])
            : new AuthSessionResource($session);
    }

    public function store(LoginRequest $request): AuthSessionResource
    {
        $session = $this->auth->login(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        // New session ID on login prevents session fixation.
        $request->session()->regenerate();

        return new AuthSessionResource($session);
    }

    public function destroy(Request $request): Response
    {
        $this->auth->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
