<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Auth\LeadScope;
use App\Enums\PortalType;
use App\Services\AuthService;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * For controllers registered once per portal (/api/{portal}/leads/...): the
 * signed-in user's LeadScope in the route's portal (its "portal" default).
 */
trait ResolvesLeadScope
{
    abstract protected function authService(): AuthService;

    protected function leadScope(Request $request): LeadScope
    {
        $slug = (string) $request->route('portal');

        return $this->authService()->leadScope(
            PortalType::fromSlug($slug) ?? throw new InvalidArgumentException("Unknown portal \"{$slug}\"."),
        );
    }
}
