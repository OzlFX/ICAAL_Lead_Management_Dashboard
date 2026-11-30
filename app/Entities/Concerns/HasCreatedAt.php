<?php

declare(strict_types=1);

namespace App\Entities\Concerns;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * "created_at" column, set automatically on insert.
 *
 * The using entity must carry #[ORM\HasLifecycleCallbacks].
 */
trait HasCreatedAt
{
    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private ?DateTimeImmutable $createdAt = null;

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    #[ORM\PrePersist]
    public function initialiseCreatedAt(): void
    {
        $this->createdAt ??= new DateTimeImmutable();
    }
}
