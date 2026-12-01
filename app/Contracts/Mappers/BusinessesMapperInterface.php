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
    public function insert(Business $business): Business;

    public function update(Business $business): Business;
}
