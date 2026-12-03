<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Entities\Business;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;

/**
 * @extends AbstractMapper<UserPermission>
 */
final class UserPermissionsMapper extends AbstractMapper implements UserPermissionsMapperInterface
{
    protected function entityClass(): string
    {
        return UserPermission::class;
    }

    public function findForUser(User $user): array
    {
        /** @var list<UserPermission> */
        return $this->select('e')
            ->addSelect('p', 'r', 'b')
            ->join('e.portal', 'p')
            ->join('e.role', 'r')
            ->leftJoin('e.business', 'b')
            ->where('e.user = :user')
            ->setParameter('user', $user)
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findForActiveUsers(): array
    {
        /** @var list<UserPermission> */
        return $this->select('e')
            ->addSelect('u', 'p', 'r', 'b')
            ->join('e.user', 'u')
            ->join('e.portal', 'p')
            ->join('e.role', 'r')
            ->leftJoin('e.business', 'b')
            ->where('u.deleted = false')
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findForUserAndPortal(User $user, PortalType $portal): ?UserPermission
    {
        return $this->findOneBy(['user' => $user, 'portal' => $portal->value]);
    }

    public function findForBusiness(Business $business): array
    {
        /** @var list<UserPermission> */
        return $this->select('e')
            ->addSelect('u')
            ->join('e.user', 'u')
            ->where('e.business = :business')
            ->andWhere('u.deleted = :deleted')
            ->setParameter('business', $business)
            ->setParameter('deleted', false)
            ->getQuery()
            ->getResult();
    }

    public function findForMembersOf(Business $business): array
    {
        $members = $this->select('m')
            ->select('IDENTITY(m.user)')
            ->where('m.business = :business');

        /** @var list<UserPermission> */
        return $this->select('e')
            ->addSelect('u', 'p', 'r', 'b')
            ->join('e.user', 'u')
            ->join('e.portal', 'p')
            ->join('e.role', 'r')
            ->leftJoin('e.business', 'b')
            ->where("e.user IN ({$members->getDQL()})")
            ->setParameter('business', $business)
            ->orderBy('u.email', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findUnassignedInstallers(): array
    {
        $otherAccess = $this->select('o')
            ->where('o.user = e.user')
            ->andWhere('o.portal <> :installer');

        /** @var list<UserPermission> */
        return $this->select('e')
            ->addSelect('u', 'p', 'r')
            ->join('e.user', 'u')
            ->join('e.portal', 'p')
            ->join('e.role', 'r')
            ->where('e.portal = :installer')
            ->andWhere('e.business IS NULL')
            ->andWhere('u.deleted = :deleted')
            ->andWhere("NOT EXISTS ({$otherAccess->getDQL()})")
            ->setParameter('installer', PortalType::Installer->value)
            ->setParameter('deleted', false)
            ->orderBy('u.email', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function insert(UserPermission $permission): UserPermission
    {
        $this->save($permission);

        return $permission;
    }

    public function update(UserPermission $permission): UserPermission
    {
        $this->save($permission);

        return $permission;
    }

    public function delete(UserPermission $permission): void
    {
        $this->remove($permission);
    }
}
