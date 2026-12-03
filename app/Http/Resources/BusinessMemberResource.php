<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\BusinessMemberScope;
use App\Auth\ManagedUser;
use App\Enums\PortalType;
use App\Enums\RoleType;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One of a business's users on the Installers page: their details, their
 * role in the business, whether the account is disabled, whether it also
 * has Management access, and whether the manager may change it.
 *
 * @property-read ManagedUser $resource
 */
final class BusinessMemberResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $account = $this->resource->account;
        $user = $account->user;
        $role = $account->permissionFor(PortalType::Installer)?->roleType();

        return [
            ...(new UserResource($user))->toArray($request),
            'name' => $this->resource->profile?->getName(),
            'phone' => $this->resource->profile?->getPhoneNumber(),
            'role' => $role === null ? null : ['slug' => $role->slug(), 'label' => $role->label()],
            'disabled' => $user->isDeleted(),
            'disabledAt' => $this->formatDate($user->getDeletedAt()),
            'managementAccess' => $account->canAccess(PortalType::Management),
            'canManage' => $this->resource->canManage,
        ];
    }

    /**
     * What the Add A User popup offers: the roles, and the accounts that
     * can be added (Installer access only, no business), each with the role
     * it has now.
     *
     * @param list<ManagedUser> $available
     *
     * @return array{
     *     roles: list<array{slug: string, label: string}>,
     *     available: list<array{id: string, email: string, name: ?string, role: ?string}>,
     * }
     */
    public static function formOptions(BusinessMemberScope $scope, array $available): array
    {
        return [
            'roles' => array_map(
                static fn (RoleType $r): array => ['slug' => $r->slug(), 'label' => $r->label()],
                $scope->assignableRoles(),
            ),
            'available' => array_map(
                static fn (ManagedUser $m): array => [
                    'id' => (string) $m->account->user->getId(),
                    'email' => $m->account->user->getEmail(),
                    'name' => $m->profile?->getName(),
                    'role' => $m->account->permissionFor(PortalType::Installer)?->roleType()->slug(),
                ],
                $available,
            ),
        ];
    }
}
