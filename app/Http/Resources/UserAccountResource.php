<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\UserAccount;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A user with the portals they may use, for the user management page.
 *
 * @property-read UserAccount $resource
 */
final class UserAccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...(new UserResource($this->resource->user))->toArray($request),
            'portals' => PortalPermissionResource::collection($this->resource->permissions),
        ];
    }

    /**
     * The portals and roles a user can be given, for the page's form.
     *
     * @return array{portals: list<array{type: string, label: string}>, roles: list<array{slug: string, label: string}>}
     */
    public static function accessOptions(): array
    {
        return [
            'portals' => array_map(
                static fn (PortalType $p): array => ['type' => $p->slug(), 'label' => $p->label()],
                PortalType::cases(),
            ),
            'roles' => array_map(
                static fn (RoleType $r): array => ['slug' => $r->slug(), 'label' => $r->label()],
                RoleType::cases(),
            ),
        ];
    }
}
