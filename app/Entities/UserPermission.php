<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasUuid;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "user_permissions" table: a user may use a portal, with a role
 * and, for the Installer portal, the business they work for. Read and write
 * it only through UserPermissionsMapper.
 *
 * One row per user per portal. Deleting a user deletes their permissions;
 * a portal, role or business that is still in use can't be deleted.
 */
#[ORM\Entity]
#[ORM\Table(name: 'user_permissions')]
#[ORM\UniqueConstraint(name: 'uniq_user_permissions_user_portal', columns: ['user_id', 'portal_id'])]
class UserPermission
{
    use HasUuid;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\ManyToOne(targetEntity: Portal::class)]
        #[ORM\JoinColumn(name: 'portal_id', nullable: false, onDelete: 'RESTRICT')]
        private Portal $portal,
        #[ORM\ManyToOne(targetEntity: Role::class)]
        #[ORM\JoinColumn(name: 'role_id', nullable: false, onDelete: 'RESTRICT')]
        private Role $role,
        #[ORM\ManyToOne(targetEntity: Business::class)]
        #[ORM\JoinColumn(name: 'business_id', nullable: true, onDelete: 'RESTRICT')]
        private ?Business $business = null,
    ) {
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getPortal(): Portal
    {
        return $this->portal;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function getBusiness(): ?Business
    {
        return $this->business;
    }

    public function changeRole(Role $role): void
    {
        $this->role = $role;
    }

    public function assignBusiness(?Business $business): void
    {
        $this->business = $business;
    }

    public function portalType(): PortalType
    {
        return PortalType::from($this->portal->getId());
    }

    public function roleType(): RoleType
    {
        return RoleType::from($this->role->getId());
    }
}
