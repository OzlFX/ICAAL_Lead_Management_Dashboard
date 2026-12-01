<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Portal;

/**
 * Sole point of entry for reading and writing the "portals" table.
 *
 * @extends MapperInterface<Portal>
 */
interface PortalsMapperInterface extends MapperInterface
{
    public function insert(Portal $portal): Portal;
}
