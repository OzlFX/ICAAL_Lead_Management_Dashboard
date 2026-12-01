<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Ability;
use App\Enums\PortalType;
use App\Services\AuthService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ability gate inside a portal: "portal.can:management,manage-users" lets
 * through only users whose Management permission grants that ability
 * (App\Enums\Ability). Use it after "portal:{slug}".
 *
 * Anyone else gets a 403 pointing back to the portal's home page. This only
 * decides who may call the endpoint; which records they may touch is checked
 * per record in the service.
 */
final readonly class EnsurePortalAbility
{
    public function __construct(private AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next, string $portal, string $ability): Response
    {
        $portalType = PortalType::fromSlug($portal)
            ?? throw new InvalidArgumentException("Unknown portal \"{$portal}\" in route middleware.");
        $abilityType = Ability::tryFrom($ability)
            ?? throw new InvalidArgumentException("Unknown ability \"{$ability}\" in route middleware.");

        $session = $this->auth->currentSession() ?? throw new AuthenticationException();
        $permission = $session->permissionFor($portalType);

        if ($permission === null || ! $abilityType->allows($permission)) {
            return new JsonResponse(
                ['message' => "You don't have permission to do this.", 'redirectTo' => $portalType->homePath()],
                JsonResponse::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
