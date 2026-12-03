<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Business;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;

/**
 * Sole point of entry for reading and writing the "user_permissions" table.
 *
 * @extends MapperInterface<UserPermission>
 */
interface UserPermissionsMapperInterface extends MapperInterface
{
    /**
     * Every portal the user may use, in portal id order.
     *
     * @return list<UserPermission>
     */
    public function findForUser(User $user): array;

    /**
     * Permissions of every active (not soft-deleted) user, in one query.
     *
     * @return list<UserPermission>
     */
    public function findForActiveUsers(): array;

    public function findForUserAndPortal(User $user, PortalType $portal): ?UserPermission;

    /**
     * The permissions of active users that give access to $business.
     *
     * @return list<UserPermission>
     */
    public function findForBusiness(Business $business): array;

    /**
     * Every permission (any portal) of every user, active or soft-deleted,
     * who has one for $business, in one query. By email, then portal id.
     *
     * @return list<UserPermission>
     */
    public function findForMembersOf(Business $business): array;

    /**
     * Installer permissions with no business, of active users who have no
     * other permission, in one query. By email.
     *
     * @return list<UserPermission>
     */
    public function findUnassignedInstallers(): array;

    public function insert(UserPermission $permission): UserPermission;

    public function update(UserPermission $permission): UserPermission;

    public function delete(UserPermission $permission): void;
}
