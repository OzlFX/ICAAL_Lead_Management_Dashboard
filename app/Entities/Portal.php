<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "portals" reference table (Management, Installer). Read and write
 * it only through PortalsMapper.
 *
 * Rows are seeded by migrations with fixed ids; App\Enums\PortalType is the
 * code's name for each id.
 */
#[ORM\Entity]
#[ORM\Table(name: 'portals')]
class Portal
{
    use HasIntegerId;

    #[ORM\Column(name: 'portal_name', type: Types::STRING, length: 255)]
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
