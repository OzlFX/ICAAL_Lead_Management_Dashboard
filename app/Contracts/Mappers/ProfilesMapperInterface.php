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

    public function insert(Profile $profile): Profile;

    public function update(Profile $profile): Profile;
}
