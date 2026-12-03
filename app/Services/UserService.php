<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\ManagedUser;
use App\Auth\PortalAccess;
use App\Auth\UserAccount;
use App\Auth\UserManagementScope;
use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Data\UserDetails;
use App\Entities\Business;
use App\Entities\Role;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;
use App\Enums\RoleType;
use App\Exceptions\DuplicateEntityException;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\OwnAccountException;
use App\Exceptions\UserAssignmentException;
use App\Files\StoredFile;
use App\Mail\Messages\UserInvitationEmail;
use App\Mail\Messages\WelcomeEmail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Routing\UrlGenerator;
use InvalidArgumentException;
use SensitiveParameter;

/**
 * User business logic: creating, inviting, listing, editing and removing
 * users, and their portal access.
 *
 * Everything a manager does goes through their UserManagementScope:
 * - lists only contain users they may see;
 * - an id outside their scope is "not found" (404), even if it exists;
 * - a user they may see but not change is refused (403);
 * - the portal, role and business they ask for are checked (422).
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
        private BusinessesMapperInterface $businesses,
        private PasswordResetService $passwordReset,
        private ProfileService $profiles,
        private MailerInterface $mailer,
        private Hasher $hasher,
        private UrlGenerator $urls,
    ) {
    }

    /**
     * Every active user the manager may see, alphabetically by email (at
     * most $limit when given; without the manager themselves when
     * $othersOnly), each with their profile and flagged with whether the
     * manager may change them.
     *
     * @return list<ManagedUser>
     */
    public function listUsers(UserManagementScope $scope, ?int $limit = null, bool $othersOnly = false): array
    {
        $permissionsByUser = [];

        foreach ($this->permissions->findForActiveUsers() as $permission) {
            $permissionsByUser[$permission->getUser()->getId()][] = $permission;
        }

        /** @var list<UserAccount> $visible */
        $visible = [];

        foreach ($this->users->findAllActive() as $user) {
            $account = new UserAccount($user, $permissionsByUser[$user->getId()] ?? []);

            if ($scope->canSee($account) && ! ($othersOnly && $scope->isSelf($account))) {
                $visible[] = $account;

                if ($limit !== null && count($visible) >= $limit) {
                    break;
                }
            }
        }

        // One query for every listed user's profile.
        $profiles = $this->profiles->profilesOf(array_map(static fn (UserAccount $a): User => $a->user, $visible));

        return array_map(
            static fn (UserAccount $account): ManagedUser => new ManagedUser(
                $account,
                $scope->canManage($account),
                $profiles[(string) $account->user->getId()] ?? null,
            ),
            $visible,
        );
    }

    /**
     * A user's profile picture, for a manager who may see them (the Users
     * page's details popup). Users outside the scope are "not found".
     *
     * @throws EntityNotFoundException
     */
    public function avatarOf(UserManagementScope $scope, string $userId): ?StoredFile
    {
        return $this->profiles->avatar($this->findVisible($scope, $userId)->user);
    }

    /**
     * The businesses the manager may put users in.
     *
     * @return list<Business>
     */
    public function assignableBusinesses(UserManagementScope $scope): array
    {
        $fixed = $scope->fixedBusiness();

        if ($fixed !== null) {
            return [$fixed];
        }

        return $scope->canAssignPortal(PortalType::Installer) ? $this->businesses->findAllActive() : [];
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
     * @throws DuplicateEntityException
     * @throws UserAssignmentException
     */
    public function inviteUser(UserManagementScope $scope, UserDetails $details): ManagedUser
    {
        $account = $this->inviteAccount($details->email, [$this->resolveAccess($scope, $details)]);

        return new ManagedUser($account, $scope->canManage($account), $this->profiles->profileOf($account->user));
    }

    /**
     * Creates an account for $email with $access but no usable password (or
     * restores the removed account with that email, replacing its access and
     * password) and emails a link to choose a password. Callers check first
     * that they may give $access.
     *
     * @param non-empty-list<PortalAccess> $access
     *
     * @throws DuplicateEntityException when an active account has $email
     */
    public function inviteAccount(string $email, array $access): UserAccount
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
     * Changes a user's email, portal, role and business.
     *
     * @throws EntityNotFoundException
     * @throws AuthorizationException
     * @throws OwnAccountException
     * @throws DuplicateEntityException
     * @throws UserAssignmentException
     */
    public function updateUser(UserManagementScope $scope, string $userId, UserDetails $details): ManagedUser
    {
        $account = $this->findManageable($scope, $userId, OwnAccountException::cannotEdit(...));
        $access = $this->resolveAccess($scope, $details);
        $user = $account->user;

        if (User::normaliseEmail($details->email) !== $user->getEmail()) {
            $this->assertEmailAvailable($details->email);
            $user->changeEmail($details->email);
            $this->users->update($user);
        }

        $account = $this->replaceAccess($user, [$access]);

        return new ManagedUser($account, $scope->canManage($account), $this->profiles->profileOf($user));
    }

    /**
     * Soft-deletes the user: they can no longer sign in, and their row and
     * access are kept (adding the same email again restores them).
     *
     * @throws EntityNotFoundException
     * @throws AuthorizationException
     * @throws OwnAccountException
     */
    public function removeUser(UserManagementScope $scope, string $userId): void
    {
        $account = $this->findManageable($scope, $userId, OwnAccountException::cannotRemove(...));

        $this->users->softDelete($account->user);
    }

    /**
     * When $business is archived: every account whose only access is that
     * business is archived (soft-deleted, so it can't sign in; adding the
     * email again restores it). An account that also has other access just
     * loses its access to the business, and its profile follows.
     *
     * @return array{archived: int, accessRemoved: int}
     */
    public function archiveAccountsOf(Business $business): array
    {
        $archived = 0;
        $accessRemoved = 0;

        foreach ($this->permissions->findForBusiness($business) as $permission) {
            $user = $permission->getUser();
            $others = array_filter(
                $this->permissions->findForUser($user),
                static fn (UserPermission $p): bool => $p->getId() !== $permission->getId(),
            );

            if ($others === []) {
                $this->users->softDelete($user);
                $archived++;

                continue;
            }

            $this->permissions->delete($permission);
            $this->profiles->syncAccess($user, $this->permissions->findForUser($user));
            $accessRemoved++;
        }

        return ['archived' => $archived, 'accessRemoved' => $accessRemoved];
    }

    /**
     * Loads a user by id and checks the manager may change them. Users
     * outside the manager's scope are reported as not found.
     *
     * @param callable(): OwnAccountException $ownAccount
     */
    private function findManageable(UserManagementScope $scope, string $userId, callable $ownAccount): UserAccount
    {
        $account = $this->findVisible($scope, $userId);

        if ($scope->isSelf($account)) {
            throw $ownAccount();
        }

        if (! $scope->canManage($account)) {
            throw new AuthorizationException("You can't change this user.");
        }

        return $account;
    }

    /**
     * Loads an active user by id, if the manager may see them. Users outside
     * the manager's scope are reported as not found.
     *
     * @throws EntityNotFoundException
     */
    private function findVisible(UserManagementScope $scope, string $userId): UserAccount
    {
        $user = $this->users->findActive($userId);
        $account = $user === null ? null : new UserAccount($user, $this->permissions->findForUser($user));

        if ($account === null || ! $scope->canSee($account)) {
            throw EntityNotFoundException::for(User::class, $userId);
        }

        return $account;
    }

    /**
     * Turns the requested portal, role and business into access the manager
     * is allowed to give.
     */
    private function resolveAccess(UserManagementScope $scope, UserDetails $details): PortalAccess
    {
        if (! $scope->canAssignPortal($details->portal)) {
            throw UserAssignmentException::portal($details->portal);
        }

        if (! $scope->canAssignRole($details->role)) {
            throw UserAssignmentException::role($details->role);
        }

        return new PortalAccess($details->portal, $details->role, $this->resolveBusiness($scope, $details));
    }

    /**
     * Installer users need a business (an Installer manager's own one);
     * Management users never have one.
     */
    private function resolveBusiness(UserManagementScope $scope, UserDetails $details): ?Business
    {
        if ($details->portal !== PortalType::Installer) {
            return null;
        }

        $fixed = $scope->fixedBusiness();

        if ($fixed !== null) {
            if ($details->businessId !== null && $details->businessId !== $fixed->getId()) {
                throw UserAssignmentException::otherBusiness();
            }

            return $fixed;
        }

        if ($details->businessId === null) {
            throw UserAssignmentException::businessRequired();
        }

        return $this->businesses->findActive($details->businessId) ?? throw UserAssignmentException::unknownBusiness();
    }

    /**
     * Brings the user's user_permissions rows in line with $access: keeps
     * matching rows, changes roles and businesses, adds missing portals,
     * removes the rest. Then updates the user's profile to match. Callers
     * check first that they may give $access.
     *
     * @param list<PortalAccess> $access
     */
    public function replaceAccess(User $user, array $access): UserAccount
    {
        /** @var array<int, PortalAccess> $wanted portal id => access */
        $wanted = [];

        foreach ($access as $grant) {
            $wanted[$grant->portal->value] = $grant;
        }

        foreach ($this->permissions->findForUser($user) as $existing) {
            $portalId = $existing->portalType()->value;
            $grant = $wanted[$portalId] ?? null;
            unset($wanted[$portalId]);

            if ($grant === null) {
                $this->permissions->delete($existing);

                continue;
            }

            $changed = false;

            if ($existing->roleType() !== $grant->role) {
                $existing->changeRole($this->role($grant->role));
                $changed = true;
            }

            if (! self::sameBusiness($existing->getBusiness(), $grant->business)) {
                $existing->assignBusiness($grant->business);
                $changed = true;
            }

            if ($changed) {
                $this->permissions->update($existing);
            }
        }

        foreach ($wanted as $portalId => $grant) {
            $this->permissions->insert(new UserPermission(
                $user,
                $this->portals->findOrFail($portalId),
                $this->role($grant->role),
                $grant->business,
            ));
        }

        $permissions = $this->permissions->findForUser($user);

        // The profile mirrors the user's access (portal, role, business).
        $this->profiles->syncAccess($user, $permissions);

        return new UserAccount($user, $permissions);
    }

    private static function sameBusiness(?Business $a, ?Business $b): bool
    {
        return $a === null ? $b === null : $a->is($b);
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
