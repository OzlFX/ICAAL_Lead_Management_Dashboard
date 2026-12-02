<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\ManagedUser;
use App\Auth\UserManagementScope;
use App\Entities\Business;
use App\Enums\PortalType;
use App\Enums\RoleType;
use App\Http\Resources\Concerns\LinksAvatars;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A user on the Users page: their details, profile (name, phone, picture),
 * portal access (with role and business), and whether the signed-in manager
 * may edit or remove them.
 *
 * @property-read ManagedUser $resource
 */
final class UserAccountResource extends JsonResource
{
    use LinksAvatars;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $account = $this->resource->account;
        $user = $account->user;
        $profile = $this->resource->profile;
        $portal = (string) $request->route('portal');

        return [
            ...(new UserResource($user))->toArray($request),
            'profile' => [
                'name' => $profile?->getName(),
                'phone' => $profile?->getPhoneNumber(),
                // Served by this portal's users API, which checks the
                // manager may see this user.
                'avatarUrl' => $this->avatarUrl("/api/{$portal}/users/{$user->getId()}/avatar", $user->getAvatarPath()),
            ],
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
