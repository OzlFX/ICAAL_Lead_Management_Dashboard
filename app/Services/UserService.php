<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\PortalAccess;
use App\Auth\UserAccount;
use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Role;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\RoleType;
use App\Exceptions\DuplicateEntityException;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\OwnAccountException;
use App\Mail\Messages\UserInvitationEmail;
use App\Mail\Messages\WelcomeEmail;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Routing\UrlGenerator;
use InvalidArgumentException;
use SensitiveParameter;

/**
 * User business logic: creating, inviting, listing and removing users, and
 * setting which portals they may use with which role.
 *
 * Reaches the database only through mapper interfaces and sends mail only
 * through MailerInterface.
 */
final readonly class UserService
{
    public function __construct(
        private UsersMapperInterface $users,
        private UserPermissionsMapperInterface $permissions,
        private PortalsMapperInterface $portals,
        private RolesMapperInterface $roles,
        private PasswordResetService $passwordReset,
        private MailerInterface $mailer,
        private Hasher $hasher,
        private UrlGenerator $urls,
    ) {
    }

    /**
     * Every active user with their portal access, by email.
     *
     * @return list<UserAccount>
     */
    public function listUsers(): array
    {
        $permissionsByUser = [];

        foreach ($this->permissions->findForActiveUsers() as $permission) {
            $permissionsByUser[$permission->getUser()->getId()][] = $permission;
        }

        return array_map(
            static fn (User $user): UserAccount => new UserAccount($user, $permissionsByUser[$user->getId()] ?? []),
            $this->users->findAllActive(),
        );
    }

    /**
     * @throws EntityNotFoundException
     */
    public function getAccount(string $id): UserAccount
    {
        $user = $this->users->findActive($id) ?? throw EntityNotFoundException::for(User::class, $id);

        return new UserAccount($user, $this->permissions->findForUser($user));
    }

    /**
     * Creates a user with a password chosen up front (`users:create`) and
     * emails them a welcome message.
     *
     * @param non-empty-list<PortalAccess> $access
     *
     * @throws DuplicateEntityException
     */
    public function createUser(string $email, #[SensitiveParameter] string $password, array $access): UserAccount
    {
        self::assertHasAccess($access);
        $this->assertEmailAvailable($email);

        $user = $this->users->insert(new User($email, $this->hasher->make($password)));
        $account = $this->replaceAccess($user, $access);

        $this->mailer->send(WelcomeEmail::for($account, $this->urls->to('/login')));

        return $account;
    }

    /**
     * Adds a user without a password and emails them a link to choose one.
     * A previously removed user with this email is restored instead.
     *
     * @param non-empty-list<PortalAccess> $access
     *
     * @throws DuplicateEntityException
     */
    public function inviteUser(string $email, array $access): UserAccount
    {
        self::assertHasAccess($access);

        $user = $this->users->findDeletedByEmail($email);

        if ($user !== null) {
            $user->restore();
            $user->changePasswordHash($this->unusablePasswordHash());
            $this->users->update($user);
        } else {
            $this->assertEmailAvailable($email);
            $user = $this->users->insert(new User($email, $this->unusablePasswordHash()));
        }

        $account = $this->replaceAccess($user, $access);

        $this->mailer->send(UserInvitationEmail::for(
            $account,
            $this->passwordReset->createLink($user),
            $this->passwordReset->linkExpiryMinutes(),
        ));

        return $account;
    }

    /**
     * Sets exactly which portals the user may use, and their role in each.
     *
     * @param non-empty-list<PortalAccess> $access
     *
     * @throws EntityNotFoundException
     * @throws OwnAccountException
     */
    public function setAccess(User $actor, string $userId, array $access): UserAccount
    {
        self::assertHasAccess($access);
        $account = $this->getAccount($userId);

        if ($account->user->getId() === $actor->getId()) {
            throw OwnAccountException::cannotChangeAccess();
        }

        return $this->replaceAccess($account->user, $access);
    }

    /**
     * Soft-deletes the user: they can no longer sign in, and their row and
     * access are kept (adding the same email again restores them).
     *
     * @throws EntityNotFoundException
     * @throws OwnAccountException
     */
    public function removeUser(User $actor, string $userId): void
    {
        $account = $this->getAccount($userId);

        if ($account->user->getId() === $actor->getId()) {
            throw OwnAccountException::cannotRemove();
        }

        $this->users->softDelete($account->user);
    }

    /**
     * Brings the user's user_permissions rows in line with $access: keeps
     * matching rows, changes roles, adds missing portals, removes the rest.
     *
     * @param list<PortalAccess> $access
     */
    private function replaceAccess(User $user, array $access): UserAccount
    {
        /** @var array<int, RoleType> $wanted portal id => role */
        $wanted = [];

        foreach ($access as $grant) {
            $wanted[$grant->portal->value] = $grant->role;
        }

        foreach ($this->permissions->findForUser($user) as $existing) {
            $portalId = $existing->portalType()->value;
            $role = $wanted[$portalId] ?? null;
            unset($wanted[$portalId]);

            if ($role === null) {
                $this->permissions->delete($existing);
            } elseif ($existing->roleType() !== $role) {
                $existing->changeRole($this->role($role));
                $this->permissions->update($existing);
            }
        }

        foreach ($wanted as $portalId => $role) {
            $this->permissions->insert(new UserPermission($user, $this->portals->findOrFail($portalId), $this->role($role)));
        }

        return new UserAccount($user, $this->permissions->findForUser($user));
    }

    private function role(RoleType $role): Role
    {
        return $this->roles->findOrFail($role->value);
    }

    private function assertEmailAvailable(string $email): void
    {
        if ($this->users->emailExists($email)) {
            throw DuplicateEntityException::forField('email', 'A user with this email address already exists.');
        }
    }

    /**
     * @param list<PortalAccess> $access
     */
    private static function assertHasAccess(array $access): void
    {
        if ($access === []) {
            throw new InvalidArgumentException('A user needs access to at least one portal.');
        }
    }

    /**
     * A hash of random bytes nobody knows: the account can't be signed in to
     * until its owner sets a password through the emailed link.
     */
    private function unusablePasswordHash(): string
    {
        return $this->hasher->make(bin2hex(random_bytes(32)));
    }
}
