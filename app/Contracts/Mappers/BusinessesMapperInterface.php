<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Business;

/**
 * Sole point of entry for reading and writing the "businesses" table.
 *
 * findAll() is ordered by business name.
 *
 * @extends MapperInterface<Business>
 */
interface BusinessesMapperInterface extends MapperInterface
{
    /**
     * Every business that isn't archived, by name (at most $limit when given).
     *
     * @return list<Business>
     */
    public function findAllActive(?int $limit = null): array;

    /**
     * Business $id, unless it's archived.
     */
    public function findActive(string $id): ?Business;

    /**
     * Every archived business, most recently archived first.
     *
     * @return list<Business>
     */
    public function findAllArchived(): array;

    /**
     * Business $id, only if it's archived.
     */
    public function findArchived(string $id): ?Business;

    public function insert(Business $business): Business;

    public function update(Business $business): Business;
}
