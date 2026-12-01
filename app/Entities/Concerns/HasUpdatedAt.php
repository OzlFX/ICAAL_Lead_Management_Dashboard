<?php

declare(strict_types=1);

namespace App\Entities\Concerns;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * "updated_at" column: NULL until the row is first changed, then set
 * automatically every time it is updated. Created rows get only created_at
 * (see HasCreatedAt). Doctrine fires PreUpdate only when a mapped field has
 * really changed, so saving an untouched entity leaves it alone.
 *
 * The using entity must carry #[ORM\HasLifecycleCallbacks].
 */
trait HasUpdatedAt
{
    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $updatedAt = null;

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    #[ORM\PreUpdate]
    public function refreshUpdatedAt(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }
}
