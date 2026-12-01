<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\HomeImprovement;

/**
 * Sole point of entry for reading and writing the "home_improvements" table.
 * findAll() is in id order (the order they were seeded in).
 *
 * @extends MapperInterface<HomeImprovement>
 */
interface HomeImprovementsMapperInterface extends MapperInterface
{
    public function insert(HomeImprovement $homeImprovement): HomeImprovement;
}
