<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\PortalsMapperInterface;
use App\Entities\Portal;

/**
 * @extends AbstractMapper<Portal>
 */
final class PortalsMapper extends AbstractMapper implements PortalsMapperInterface
{
    protected function entityClass(): string
    {
        return Portal::class;
    }

    public function insert(Portal $portal): Portal
    {
        $this->save($portal);

        return $portal;
    }
}
