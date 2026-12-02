<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Entities\Profile;
use App\Entities\User;

/**
 * @extends AbstractMapper<Profile>
 */
final class ProfilesMapper extends AbstractMapper implements ProfilesMapperInterface
{
    protected function entityClass(): string
    {
        return Profile::class;
    }

    protected function defaultOrder(): array
    {
        return ['createdAt' => 'ASC'];
    }

    public function findForUser(User $user): ?Profile
    {
        return $this->findOneBy(['user' => $user]);
    }

    public function findForUsers(array $users): array
    {
        if ($users === []) {
            return [];
        }

        /** @var list<Profile> $profiles */
        $profiles = $this->select('p')
            ->where('p.user IN (:users)')
            ->setParameter('users', $users)
            ->getQuery()
            ->getResult();

        $byUser = [];

        foreach ($profiles as $profile) {
            $byUser[(string) $profile->getUser()->getId()] = $profile;
        }

        return $byUser;
    }

    public function insert(Profile $profile): Profile
    {
        $this->save($profile);

        return $profile;
    }

    public function update(Profile $profile): Profile
    {
        $this->save($profile);

        return $profile;
    }
}
