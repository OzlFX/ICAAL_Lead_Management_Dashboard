<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Profile;
use App\Entities\User;

/**
 * Sole point of entry for reading and writing the "profiles" table.
 *
 * @extends MapperInterface<Profile>
 */
interface ProfilesMapperInterface extends MapperInterface
{
    public function findForUser(User $user): ?Profile;

    /**
     * The profiles of $users in one query, keyed by user id (users without
     * one are left out).
     *
     * @param list<User> $users
     *
     * @return array<string, Profile>
     */
    public function findForUsers(array $users): array;

    public function insert(Profile $profile): Profile;

    public function update(Profile $profile): Profile;
}
