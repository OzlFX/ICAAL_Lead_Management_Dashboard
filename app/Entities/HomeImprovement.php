<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "home_improvements" reference table (Solar, Boiler, …), seeded by
 * a migration. Enquiries are for one home improvement, and each business has
 * one as its type: a business sees the enquiries of its type as leads.
 * Read and write it only through HomeImprovementsMapper.
 */
#[ORM\Entity]
#[ORM\Table(name: 'home_improvements')]
class HomeImprovement
{
    use HasIntegerId;

    #[ORM\Column(name: 'improvement', type: Types::STRING, length: 255)]
    private string $name;

    public function __construct(string $name)
    {
        $this->name = trim($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function is(?self $other): bool
    {
        return $other !== null && $other->getId() === $this->getId();
    }
}
