<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\LeadStatusChangesMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\LeadStatusChange;

/**
 * @extends AbstractMapper<LeadStatusChange>
 */
final class LeadStatusChangesMapper extends AbstractMapper implements LeadStatusChangesMapperInterface
{
    protected function entityClass(): string
    {
        return LeadStatusChange::class;
    }

    public function findForEnquiry(Enquiry $enquiry, ?Business $while = null): array
    {
        $query = $this->select('e')
            ->addSelect('s', 'b', 'u', 'p')
            ->join('e.status', 's')
            ->leftJoin('e.business', 'b')
            ->leftJoin('e.changedBy', 'u')
            ->leftJoin('e.portal', 'p')
            ->where('e.enquiry = :enquiry')
            ->setParameter('enquiry', $enquiry)
            ->orderBy('e.createdAt', 'ASC')
            ->addOrderBy('e.id', 'ASC');

        if ($while !== null) {
            $query->andWhere('e.business = :business')->setParameter('business', $while);
        }

        /** @var list<LeadStatusChange> */
        return $query->getQuery()->getResult();
    }

    public function insert(LeadStatusChange $change): LeadStatusChange
    {
        $this->save($change);

        return $change;
    }
}
