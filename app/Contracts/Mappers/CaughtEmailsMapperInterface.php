<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\CaughtEmail;

/**
 * Sole point of entry for reading and writing the "caught_emails" table.
 *
 * @extends MapperInterface<CaughtEmail>
 */
interface CaughtEmailsMapperInterface extends MapperInterface
{
    /**
     * Newest first.
     *
     * @return list<CaughtEmail>
     */
    public function findLatest(int $limit): array;

    public function insert(CaughtEmail $email): CaughtEmail;

    public function delete(CaughtEmail $email): void;

    /**
     * @return int Number of rows removed.
     */
    public function deleteAll(): int;
}
