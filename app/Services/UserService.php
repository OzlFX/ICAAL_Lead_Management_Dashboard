<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use App\Enums\UserType;
use App\Exceptions\DuplicateEntityException;
use App\Mail\Messages\WelcomeEmail;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Routing\UrlGenerator;
use SensitiveParameter;

/**
 * User business logic. Reaches the database only through UsersMapperInterface
 * and sends mail only through MailerInterface.
 */
final readonly class UserService
{
    public function __construct(
        private UsersMapperInterface $users,
        private MailerInterface $mailer,
        private Hasher $hasher,
        private UrlGenerator $urls,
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

    /**
     * @throws DuplicateEntityException
     */
    public function createUser(
        string $name,
        string $email,
        #[SensitiveParameter] string $password,
        UserType $type,
    ): User {
        if ($this->users->emailExists($email)) {
            throw DuplicateEntityException::forField('email', 'A user with this email address already exists.');
        }

        $user = $this->users->insert(new User($name, $email, $this->hasher->make($password), $type));

        $this->mailer->send(WelcomeEmail::for($user, $this->urls->to('/login')));

        return $user;
    }
}
