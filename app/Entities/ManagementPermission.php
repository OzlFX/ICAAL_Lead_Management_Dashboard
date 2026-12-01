<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "management_permissions" table: the permissions that can exist in
 * the Management portal. Read and write it only through
 * ManagementPermissionsMapper.
 */
#[ORM\Entity]
#[ORM\Table(name: 'management_permissions')]
class ManagementPermission
{
    use HasIntegerId;

    #[ORM\Column(type: Types::TEXT)]
    private string $description;

    public function __construct(string $description)
    {
        $this->describe($description);
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function describe(string $description): void
    {
        $this->description = trim($description);
    }
}
