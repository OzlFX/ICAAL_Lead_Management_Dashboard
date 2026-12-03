<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Entities\Business;
use App\Entities\Customer;
use App\Entities\Enquiry;
use App\Entities\LeadEmail;
use App\Entities\LeadNote;
use App\Entities\LeadStatusChange;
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

    public function existsForCustomer(Customer $customer): bool
    {
        return $this->findOneBy(['customer' => $customer]) !== null;
    }

    public function delete(Enquiry $enquiry): void
    {
        // The database deletes its history, notes and sent-email records
        // (ON DELETE CASCADE). Forget any already loaded, so the next flush
        // doesn't find them pointing at a lead that's gone.
        $identityMap = $this->entityManager->getUnitOfWork()->getIdentityMap();

        foreach ([LeadStatusChange::class, LeadNote::class, LeadEmail::class] as $class) {
            foreach ($identityMap[$class] ?? [] as $child) {
                if ($child instanceof $class && $child->getEnquiry() === $enquiry) {
                    $this->entityManager->detach($child);
                }
            }
        }

        $this->remove($enquiry);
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
