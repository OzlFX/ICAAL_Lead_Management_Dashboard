<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\PortalType;
use App\Enums\RoleType;
use App\Services\AuthService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role gate inside a portal: "portal.role:management,super-admin" lets
 * through only users whose role in the Management portal is Super Admin.
 *
 * Use it after "portal:{slug}". Anyone else gets a 403 pointing back to the
 * portal's home page.
 */
final readonly class EnsurePortalRole
{
    public function __construct(private AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next, string $portal, string $role): Response
    {
        $portalType = PortalType::fromSlug($portal)
            ?? throw new InvalidArgumentException("Unknown portal \"{$portal}\" in route middleware.");
        $roleType = RoleType::fromSlug($role)
            ?? throw new InvalidArgumentException("Unknown role \"{$role}\" in route middleware.");

        $session = $this->auth->currentSession() ?? throw new AuthenticationException();

        if (! $session->hasRole($portalType, $roleType)) {
            return new JsonResponse(
                [
                    'message' => "Only {$roleType->label()} users can do this.",
                    'redirectTo' => $portalType->homePath(),
                ],
                JsonResponse::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
