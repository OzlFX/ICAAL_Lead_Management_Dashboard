<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use App\Exceptions\DuplicateEntityException;
use App\Mail\Messages\WelcomeEmail;

/**
 * User business logic. Reaches the database only through UsersMapperInterface
 * and sends mail only through MailerInterface.
 */
final readonly class UserService
{
    public function __construct(
        private UsersMapperInterface $users,
        private MailerInterface $mailer,
    ) {
    }

    /**
     * @return list<User>
     */
    public function listUsers(): array
    {
        return $this->users->findAll();
    }

    public function getUser(int $id): User
    {
        return $this->users->findOrFail($id);
    }

    public function createUser(string $name, string $email): User
    {
        if ($this->users->emailExists($email)) {
            throw DuplicateEntityException::forField('email', 'A user with this email address already exists.');
        }

        $user = $this->users->insert(new User($name, $email));

        $this->mailer->send(WelcomeEmail::for($user));

        return $user;
    }
}
