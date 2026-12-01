<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\PasswordResetTokensMapperInterface;
use App\Entities\PasswordResetToken;
use App\Entities\User;

/**
 * @extends AbstractMapper<PasswordResetToken>
 */
final class PasswordResetTokensMapper extends AbstractMapper implements PasswordResetTokensMapperInterface
{
    protected function entityClass(): string
    {
        return PasswordResetToken::class;
    }

    public function findByTokenHash(string $tokenHash): ?PasswordResetToken
    {
        return $this->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function insert(PasswordResetToken $token): PasswordResetToken
    {
        $this->save($token);

        return $token;
    }

    public function deleteForUser(User $user): int
    {
        return $this->removeWhere('e.user = :user', ['user' => $user]);
    }
}
