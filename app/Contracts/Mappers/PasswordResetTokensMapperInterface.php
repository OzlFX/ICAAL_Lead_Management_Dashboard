<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\PasswordResetToken;
use App\Entities\User;

/**
 * Sole point of entry for reading and writing the "password_reset_tokens" table.
 *
 * @extends MapperInterface<PasswordResetToken>
 */
interface PasswordResetTokensMapperInterface extends MapperInterface
{
    public function findByTokenHash(string $tokenHash): ?PasswordResetToken;

    public function insert(PasswordResetToken $token): PasswordResetToken;

    /**
     * @return int Number of tokens removed.
     */
    public function deleteForUser(User $user): int;
}
