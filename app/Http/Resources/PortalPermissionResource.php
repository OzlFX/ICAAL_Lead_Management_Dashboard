<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\UserPermission;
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

        return [
            'type' => $portal->slug(),
            'label' => $portal->label(),
            'homePath' => $portal->homePath(),
            'role' => [
                'id' => $role->value,
                'slug' => $role->slug(),
                'label' => $role->label(),
            ],
        ];
    }
}
