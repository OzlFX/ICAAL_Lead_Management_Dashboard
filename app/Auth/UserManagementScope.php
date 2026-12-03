<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\Business;
use App\Entities\User;
use App\Enums\Ability;
use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * Which users a manager may see and change on the Users page, from the
 * portal they are working in. Every user-management request goes through
 * this, so the rules are enforced on the server for each record, not just
 * by hiding UI.
 *
 * | Manager                  | Sees (never Super Admins)                     | May give        | May change                    |
 * |--------------------------|-----------------------------------------------|-----------------|-------------------------------|
 * | Management Super Admin   | every user                                    | either portal   | all of them except themselves |
 * | Management Admin         | users whose access is Management only         | Management only | all of them except themselves |
 * | Installer (Super) Admin  | users whose access is their own business only | Installer only  | all of them except themselves |
 *
 * Super Admin accounts never appear on the Users page, and nobody can hand
 * out the Super Admin role there (only `users:create`).
 */
final readonly class UserManagementScope
{
    /** Roles that can be given from the Users page. */
    private const array ASSIGNABLE_ROLES = [RoleType::Admin, RoleType::Staff];

    private function __construct(
        public User $actor,
        public PortalType $portal,
        public RoleType $role,
        public ?Business $business,
    ) {
    }

    /**
     * The scope of $session's user when managing users from $portal, or null
     * if they may not manage users there.
     */
    public static function for(AuthSession $session, PortalType $portal): ?self
    {
        $permission = $session->permissionFor($portal);

        if ($permission === null || ! Ability::ManageUsers->allows($permission)) {
            return null;
        }

        return new self($session->user, $portal, $permission->roleType(), $permission->getBusiness());
    }

    public function canSee(UserAccount $target): bool
    {
        if ($target->isSuperAdmin()) {
            return false;
        }

        return match ($this->portal) {
            PortalType::Management => $this->role === RoleType::SuperAdmin || $target->hasOnlyAccessTo(PortalType::Management),
            PortalType::Installer => $this->belongsToOwnBusiness($target),
        };
    }

    public function isSelf(UserAccount $target): bool
    {
        return $target->user->getId() === $this->actor->getId();
    }

    /**
     * Managers may change every user they can see, except themselves.
     */
    public function canManage(UserAccount $target): bool
    {
        return $this->canSee($target) && ! $this->isSelf($target);
    }

    /**
     * @return list<PortalType>
     */
    public function assignablePortals(): array
    {
        return match ($this->portal) {
            PortalType::Management => $this->role === RoleType::SuperAdmin ? PortalType::cases() : [PortalType::Management],
            PortalType::Installer => [PortalType::Installer],
        };
    }

    /**
     * @return list<RoleType>
     */
    public function assignableRoles(): array
    {
        return self::ASSIGNABLE_ROLES;
    }

    public function canAssignPortal(PortalType $portal): bool
    {
        return in_array($portal, $this->assignablePortals(), true);
    }

    public function canAssignRole(RoleType $role): bool
    {
        return in_array($role, $this->assignableRoles(), true);
    }

    /**
     * Installer managers can only put users in their own business.
     */
    public function fixedBusiness(): ?Business
    {
        return $this->portal === PortalType::Installer ? $this->business : null;
    }

    /**
     * Every permission of $target is Installer access to this manager's
     * business (and there is at least one).
     */
    private function belongsToOwnBusiness(UserAccount $target): bool
    {
        if ($this->business === null || ! $target->hasOnlyAccessTo(PortalType::Installer)) {
            return false;
        }

        foreach ($target->permissions as $permission) {
            if (! $this->business->is($permission->getBusiness())) {
                return false;
            }
        }

        return true;
    }

}
