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

    public function findAllActive(?int $limit = null): array
    {
        /** @var list<Business> */
        return $this->select('b')
            ->where('b.archived = :archived')
            ->setParameter('archived', false)
            ->orderBy('b.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findActive(string $id): ?Business
    {
        return $this->findOneBy(['id' => $id, 'archived' => false]);
    }

    public function findAllArchived(): array
    {
        /** @var list<Business> */
        return $this->select('b')
            ->where('b.archived = :archived')
            ->setParameter('archived', true)
            ->orderBy('b.archivedAt', 'DESC')
            ->addOrderBy('b.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findArchived(string $id): ?Business
    {
        return $this->findOneBy(['id' => $id, 'archived' => true]);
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
