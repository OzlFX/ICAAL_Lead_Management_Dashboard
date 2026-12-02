<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Files\FileStorageInterface;
use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Data\ProfileDetails;
use App\Entities\Profile;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\InvalidUploadException;
use App\Files\StoredFile;

/**
 * A user's profile (the "profiles" table) and profile picture.
 *
 * Details and pictures are changed only for the user passed in by the
 * controller (always the signed-in user), so nobody can reach another
 * user's profile or picture.
 */
final readonly class ProfileService
{
    /** Allowed picture types (extension => MIME type). No SVG: it can carry scripts. */
    public const array AVATAR_TYPES = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public const int MAX_AVATAR_KILOBYTES = 2048;

    private const string AVATAR_DIRECTORY = 'avatars';

    public function __construct(
        private UsersMapperInterface $users,
        private ProfilesMapperInterface $profiles,
        private FileStorageInterface $files,
    ) {
    }

    public function profileOf(User $user): ?Profile
    {
        return $this->profiles->findForUser($user);
    }

    /**
     * The profiles of several users at once, keyed by user id.
     *
     * @param list<User> $users
     *
     * @return array<string, Profile>
     */
    public function profilesOf(array $users): array
    {
        return $this->profiles->findForUsers($users);
    }

    /**
     * How $user is shown to others (e.g. on a lead's history and notes):
     * the name on their profile, else their email address.
     */
    public function displayName(User $user): string
    {
        return $this->profileOf($user)?->getName() ?? $user->getEmail();
    }

    /**
     * Name and phone number from the settings popup.
     *
     * @throws EntityNotFoundException if the user has no profile yet
     */
    public function updateDetails(User $user, ProfileDetails $details): Profile
    {
        $profile = $this->profiles->findForUser($user)
            ?? throw EntityNotFoundException::for(Profile::class, (string) $user->getId());

        $profile->changeDetails($details->name, $details->phone);

        return $this->profiles->update($profile);
    }

    /**
     * Copies the user's first portal permission (portal, role, business)
     * into their profile, creating the profile if needed. Called whenever a
     * user's access changes; nothing happens for a user with no permission.
     *
     * @param list<UserPermission> $permissions In portal id order.
     */
    public function syncAccess(User $user, array $permissions): ?Profile
    {
        $primary = $permissions[0] ?? null;
        $profile = $this->profiles->findForUser($user);

        if ($primary === null) {
            return $profile;
        }

        if ($profile === null) {
            return $this->profiles->insert(new Profile(
                $user,
                $primary->getPortal(),
                $primary->getRole(),
                $primary->getBusiness(),
            ));
        }

        $profile->changeAccess($primary->getPortal(), $primary->getRole(), $primary->getBusiness());

        return $this->profiles->update($profile);
    }

    /**
     * Stores a new picture under a random name and removes the old one.
     * The type is read from the image itself, never from the file name.
     *
     * @throws InvalidUploadException when the contents aren't a JPG, PNG or WebP image
     */
    public function replaceAvatar(User $user, string $contents): User
    {
        $extension = self::imageExtension($contents)
            ?? throw InvalidUploadException::for('avatar', 'The picture must be a JPG, PNG or WebP image.');

        $path = sprintf('%s/%s-%s.%s', self::AVATAR_DIRECTORY, $user->getId(), bin2hex(random_bytes(8)), $extension);
        $this->files->put($path, $contents);

        $old = $user->getAvatarPath();
        $user->changeAvatarPath($path);
        $this->users->update($user);

        if ($old !== null) {
            $this->files->delete($old);
        }

        return $user;
    }

    public function removeAvatar(User $user): User
    {
        $old = $user->getAvatarPath();

        if ($old === null) {
            return $user;
        }

        $user->changeAvatarPath(null);
        $this->users->update($user);
        $this->files->delete($old);

        return $user;
    }

    /**
     * The user's own picture, or null if they haven't set one.
     */
    public function avatar(User $user): ?StoredFile
    {
        $path = $user->getAvatarPath();
        $contents = $path === null ? null : $this->files->get($path);

        if ($path === null || $contents === null) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return new StoredFile($contents, self::AVATAR_TYPES[$extension] ?? 'application/octet-stream');
    }

    /**
     * "jpg", "png" or "webp" if $contents is really such an image.
     */
    private static function imageExtension(string $contents): ?string
    {
        $info = @getimagesizefromstring($contents);
        $extension = $info === false ? false : array_search($info['mime'], self::AVATAR_TYPES, true);

        return is_string($extension) ? $extension : null;
    }
}
