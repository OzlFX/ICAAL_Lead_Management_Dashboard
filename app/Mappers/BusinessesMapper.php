<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Entities\Business;

/**
 * @extends AbstractMapper<Business>
 */
final class BusinessesMapper extends AbstractMapper implements BusinessesMapperInterface
{
    protected function entityClass(): string
    {
        return Business::class;
    }

    protected function defaultOrder(): array
    {
        return ['name' => 'ASC'];
    }

    public function insert(Business $business): Business
    {
        $this->save($business);

        return $business;
    }

    public function update(Business $business): Business
    {
        $this->save($business);

        return $business;
    }
}
