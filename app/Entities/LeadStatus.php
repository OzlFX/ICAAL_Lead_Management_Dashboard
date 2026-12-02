<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "lead_statuses" reference table (Unallocated, Allocated, In
 * Progress, Won, Lost, Rejected), seeded by a migration with fixed ids.
 * App\Enums\LeadStatusType is the code's name for each id. Read and write it
 * only through LeadStatusesMapper.
 */
#[ORM\Entity]
#[ORM\Table(name: 'lead_statuses')]
class LeadStatus
{
    use HasIntegerId;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $description;

    public function __construct(string $description)
    {
        $this->description = trim($description);
    }

    public function getDescription(): string
    {
        return $this->description;
    }
}
