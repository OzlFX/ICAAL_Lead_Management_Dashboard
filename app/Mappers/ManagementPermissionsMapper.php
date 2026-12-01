<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\ManagementPermissionsMapperInterface;
use App\Entities\ManagementPermission;

/**
 * @extends AbstractMapper<ManagementPermission>
 */
final class ManagementPermissionsMapper extends AbstractMapper implements ManagementPermissionsMapperInterface
{
    protected function entityClass(): string
    {
        return ManagementPermission::class;
    }

    public function insert(ManagementPermission $permission): ManagementPermission
    {
        $this->save($permission);

        return $permission;
    }

    public function update(ManagementPermission $permission): ManagementPermission
    {
        $this->save($permission);

        return $permission;
    }

    public function delete(ManagementPermission $permission): void
    {
        $this->remove($permission);
    }
}
