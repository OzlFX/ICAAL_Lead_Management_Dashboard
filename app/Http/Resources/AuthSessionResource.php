<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\AuthSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in user plus the portals they may use. Returned by login and by
 * the "current session" endpoint, so the frontend reads one shape.
 *
 * "portal" is where the user lands after signing in (their first portal);
 * "portals" lists every portal they may open, with their role in each.
 *
 * @property-read AuthSession $resource
 */
final class AuthSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $default = $this->resource->permissionFor($this->resource->defaultPortal());

        return [
            'user' => new UserResource($this->resource->user),
            'portal' => new PortalPermissionResource($default),
            'portals' => PortalPermissionResource::collection($this->resource->permissions),
        ];
    }
}
