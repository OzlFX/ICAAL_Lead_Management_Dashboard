<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use App\Entities\Concerns\HasUpdatedAt;
use App\Enums\UserType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "users" table. Read and write it only through UsersMapper.
 *
 * Holds a password HASH only. Hashing happens in the services, so the entity
 * has no dependency on a hashing library.
 */
#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[ORM\HasLifecycleCallbacks]
class User
{
    use HasIntegerId;
    use HasCreatedAt;
    use HasUpdatedAt;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $email;

    #[ORM\Column(name: 'password', type: Types::STRING, length: 255)]
    private string $passwordHash;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: UserType::class)]
    private UserType $type;

    public function __construct(string $name, string $email, string $passwordHash, UserType $type)
    {
        $this->rename($name);
        $this->changeEmail($email);
        $this->changePasswordHash($passwordHash);
        $this->type = $type;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getType(): UserType
    {
        return $this->type;
    }

    public function rename(string $name): void
    {
        $this->name = trim($name);
    }

    public function changeEmail(string $email): void
    {
        $this->email = self::normaliseEmail($email);
    }

    public function changePasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    /**
     * Single definition of how emails are stored, so look-ups match writes.
     */
    public static function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
