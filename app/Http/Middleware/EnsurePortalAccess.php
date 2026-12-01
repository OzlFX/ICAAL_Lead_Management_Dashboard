<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\PortalType;
use App\Services\AuthService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Portal gate: "portal:management" lets through only users with a
 * user_permissions row for the Management portal.
 *
 * Other signed-in users get a 403 that says where their own portal is.
 */
final readonly class EnsurePortalAccess
{
    public function __construct(private AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next, string $portal): Response
    {
        $requested = PortalType::fromSlug($portal)
            ?? throw new InvalidArgumentException("Unknown portal \"{$portal}\" in route middleware.");

        $session = $this->auth->currentSession() ?? throw new AuthenticationException();

        if (! $session->canAccess($requested)) {
            return new JsonResponse(
                [
                    'message' => 'You do not have access to this portal.',
                    'redirectTo' => $session->defaultPortal()->homePath(),
                ],
                JsonResponse::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
