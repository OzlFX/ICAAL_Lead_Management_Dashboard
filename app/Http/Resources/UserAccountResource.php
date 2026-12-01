<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\ManagedUser;
use App\Auth\UserManagementScope;
use App\Entities\Business;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A user on the Users page: their details, portal access (with role and
 * business), and whether the signed-in manager may edit or remove them.
 *
 * @property-read ManagedUser $resource
 */
final class UserAccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $account = $this->resource->account;

        return [
            ...(new UserResource($account->user))->toArray($request),
            'portals' => PortalPermissionResource::collection($account->permissions),
            'canManage' => $this->resource->canManage,
        ];
    }

    /**
     * What this manager may choose in the Add/Edit user popup. Built from
     * their scope, so the form only offers what the server will accept.
     *
     * @param list<Business> $businesses
     *
     * @return array<string, mixed>
     */
    public static function formOptions(UserManagementScope $scope, array $businesses): array
    {
        return [
            'portals' => array_map(
                static fn (PortalType $p): array => ['type' => $p->slug(), 'label' => $p->label()],
                $scope->assignablePortals(),
            ),
            'roles' => array_map(
                static fn (RoleType $r): array => ['slug' => $r->slug(), 'label' => $r->label()],
                $scope->assignableRoles(),
            ),
            'businesses' => array_map(
                static fn (Business $b): array => ['id' => $b->getId(), 'name' => $b->getName()],
                $businesses,
            ),
            // Installer managers always add users to their own business.
            'businessFixed' => $scope->fixedBusiness() !== null,
        ];
    }
}
