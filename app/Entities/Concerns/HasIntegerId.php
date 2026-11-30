<?php

declare(strict_types=1);

namespace App\Entities\Concerns;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Auto-incrementing integer primary key, shared by every entity.
 */
trait HasIntegerId
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    /**
     * Null until the entity has been inserted by its mapper.
     */
    public function getId(): ?int
    {
        return $this->id;
    }
}
