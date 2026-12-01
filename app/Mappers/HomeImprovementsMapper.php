<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\HomeImprovementsMapperInterface;
use App\Entities\HomeImprovement;

/**
 * @extends AbstractMapper<HomeImprovement>
 */
final class HomeImprovementsMapper extends AbstractMapper implements HomeImprovementsMapperInterface
{
    protected function entityClass(): string
    {
        return HomeImprovement::class;
    }

    public function insert(HomeImprovement $homeImprovement): HomeImprovement
    {
        $this->save($homeImprovement);

        return $homeImprovement;
    }
}
