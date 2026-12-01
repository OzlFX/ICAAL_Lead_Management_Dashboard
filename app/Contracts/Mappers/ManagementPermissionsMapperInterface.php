<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\ManagementPermission;

/**
 * Sole point of entry for reading and writing the "management_permissions" table.
 *
 * @extends MapperInterface<ManagementPermission>
 */
interface ManagementPermissionsMapperInterface extends MapperInterface
{
    public function insert(ManagementPermission $permission): ManagementPermission;

    public function update(ManagementPermission $permission): ManagementPermission;

    public function delete(ManagementPermission $permission): void;
}
