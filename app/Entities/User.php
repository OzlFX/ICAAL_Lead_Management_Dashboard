<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasUpdatedAt;
use App\Entities\Concerns\HasUuid;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "users" table. Read and write it only through UsersMapper.
 *
 * Holds a password HASH only. Hashing happens in the services, so the entity
 * has no dependency on a hashing library. Which portals a user may use, and
 * with which role, lives in "user_permissions" (UserPermission).
 *
 * Users are soft-deleted: the row stays, flagged "deleted", and can no longer
 * sign in.
 */
#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[ORM\HasLifecycleCallbacks]
class User
{
    use HasUuid;
    use HasCreatedAt;
    use HasUpdatedAt;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $email;

    #[ORM\Column(name: 'password', type: Types::STRING, length: 255)]
    private string $passwordHash;

    /**
     * false (the default, 0 in the database): active. true: soft-deleted.
     */
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $deleted = false;

    #[ORM\Column(name: 'deleted_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    /**
     * Where the profile picture is kept in file storage (FileStorageInterface),
     * never a public URL: it is only served to its owner.
     */
    #[ORM\Column(name: 'avatar_path', type: Types::STRING, length: 255, nullable: true)]
    private ?string $avatarPath = null;

    public function __construct(string $email, string $passwordHash)
    {
        $this->changeEmail($email);
        $this->changePasswordHash($passwordHash);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function isDeleted(): bool
    {
        return $this->deleted;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function getAvatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function changeAvatarPath(?string $path): void
    {
        $this->avatarPath = $path;
    }

    public function changeEmail(string $email): void
    {
        $this->email = self::normaliseEmail($email);
    }

    public function changePasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    public function markDeleted(DateTimeImmutable $at = new DateTimeImmutable()): void
    {
        $this->deleted = true;
        $this->deletedAt = $at;
    }

    /**
     * Back to the default "not deleted" state (deleted false, deleted_at NULL).
     */
    public function restore(): void
    {
        $this->deleted = false;
        $this->deletedAt = null;
    }

    /**
     * Single definition of how emails are stored, so look-ups match writes.
     */
    public static function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
