<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "roles" reference table (Super Admin, Admin, Staff). Read and
 * write it only through RolesMapper.
 *
 * Rows are seeded by migrations with fixed ids; App\Enums\RoleType is the
 * code's name for each id.
 */
#[ORM\Entity]
#[ORM\Table(name: 'roles')]
class Role
{
    use HasIntegerId;

    #[ORM\Column(name: 'role_name', type: Types::STRING, length: 255)]
    private string $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
