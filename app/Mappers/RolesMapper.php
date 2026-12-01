<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\RolesMapperInterface;
use App\Entities\Role;

/**
 * @extends AbstractMapper<Role>
 */
final class RolesMapper extends AbstractMapper implements RolesMapperInterface
{
    protected function entityClass(): string
    {
        return Role::class;
    }

    public function insert(Role $role): Role
    {
        $this->save($role);

        return $role;
    }
}
