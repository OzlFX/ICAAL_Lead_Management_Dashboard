<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Role;

/**
 * Sole point of entry for reading and writing the "roles" table.
 *
 * @extends MapperInterface<Role>
 */
interface RolesMapperInterface extends MapperInterface
{
    public function insert(Role $role): Role;
}
