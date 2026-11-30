<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Auth\AuthenticatedUser;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Portal gate: "user.type:admin" lets only admin users through.
 *
 * Other signed-in users get a 403 that says where their own portal is.
 */
final class EnsureUserType
{
    public function handle(Request $request, Closure $next, string $type): Response
    {
        $user = $request->user();

        if (! $user instanceof AuthenticatedUser) {
            throw new AuthenticationException();
        }

        $userType = $user->entity()->getType();

        if ($userType->value !== $type) {
            return new JsonResponse(
                ['message' => 'You do not have access to this portal.', 'redirectTo' => $userType->homePath()],
                JsonResponse::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
