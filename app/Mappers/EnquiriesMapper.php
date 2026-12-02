<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Data\LeadFilters;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends AbstractMapper<Enquiry>
 */
final class EnquiriesMapper extends AbstractMapper implements EnquiriesMapperInterface
{
    protected function entityClass(): string
    {
        return Enquiry::class;
    }

    public function findNewestFirst(?int $limit = null, ?LeadFilters $filters = null): array
    {
        /** @var list<Enquiry> */
        return $this->newestFirst($limit, $filters)->getQuery()->getResult();
    }

    public function findAllocatedTo(Business $business, ?int $limit = null, ?LeadFilters $filters = null): array
    {
        /** @var list<Enquiry> */
        return $this->newestFirst($limit, $filters)
            ->andWhere('e.business = :business')
            ->setParameter('business', $business)
            ->getQuery()
            ->getResult();
    }

    public function findSources(?Business $allocatedTo = null): array
    {
        $query = $this->select('e')
            ->select('DISTINCT e.source')
            ->orderBy('e.source', 'ASC');

        if ($allocatedTo !== null) {
            $query->where('e.business = :business')->setParameter('business', $allocatedTo);
        }

        /** @var list<string> */
        return array_map('strval', $query->getQuery()->getSingleColumnResult());
    }

    public function insert(Enquiry $enquiry): Enquiry
    {
        $this->save($enquiry);

        return $enquiry;
    }

    public function update(Enquiry $enquiry): Enquiry
    {
        $this->save($enquiry);

        return $enquiry;
    }

    /**
     * Enquiries with their customer, home improvement, status and business,
     * newest first; only those matching $filters when given.
     */
    private function newestFirst(?int $limit, ?LeadFilters $filters = null): QueryBuilder
    {
        $query = $this->select('e')
            ->addSelect('c', 'h', 's', 'b')
            ->join('e.customer', 'c')
            ->join('e.homeImprovement', 'h')
            ->join('e.status', 's')
            ->leftJoin('e.business', 'b')
            ->orderBy('e.createdAt', 'DESC')
            ->addOrderBy('e.id', 'DESC');

        if ($limit !== null) {
            $query->setMaxResults($limit);
        }

        if ($filters?->status !== null) {
            $query->andWhere('s.id = :status')->setParameter('status', $filters->status->value);
        }

        if ($filters?->source !== null) {
            $query->andWhere('e.source = :source')->setParameter('source', $filters->source);
        }

        return $query;
    }
}
