<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use App\Entities\Concerns\HasUpdatedAt;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "users" table. Read and write it only through UsersMapper.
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

    public function __construct(string $name, string $email)
    {
        $this->rename($name);
        $this->changeEmail($email);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function rename(string $name): void
    {
        $this->name = trim($name);
    }

    public function changeEmail(string $email): void
    {
        $this->email = self::normaliseEmail($email);
    }

    /**
     * Single definition of how emails are stored, so look-ups match writes.
     */
    public static function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
