<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\UserPermission;
use App\Enums\Ability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One portal a user may use, with their role in it.
 *
 * @property-read UserPermission $resource
 */
final class PortalPermissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $portal = $this->resource->portalType();
        $role = $this->resource->roleType();
        $business = $this->resource->getBusiness();

        return [
            'type' => $portal->slug(),
            'label' => $portal->label(),
            'homePath' => $portal->homePath(),
            'role' => [
                'id' => $role->value,
                'slug' => $role->slug(),
                'label' => $role->label(),
            ],
            'business' => $business === null ? null : ['id' => $business->getId(), 'name' => $business->getName()],
            // What this permission allows (App\Enums\Ability). The frontend
            // uses it only to choose what to show; the server checks again.
            'abilities' => array_map(
                static fn (Ability $ability): string => $ability->value,
                Ability::grantedBy($this->resource),
            ),
        ];
    }
}
