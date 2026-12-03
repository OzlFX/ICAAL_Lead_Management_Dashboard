<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\LeadNotesMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\LeadNote;

/**
 * @extends AbstractMapper<LeadNote>
 */
final class LeadNotesMapper extends AbstractMapper implements LeadNotesMapperInterface
{
    protected function entityClass(): string
    {
        return LeadNote::class;
    }

    public function findForEnquiry(Enquiry $enquiry, ?Business $by = null): array
    {
        $query = $this->select('e')
            ->addSelect('b', 'u')
            ->join('e.business', 'b')
            ->leftJoin('e.author', 'u')
            ->where('e.enquiry = :enquiry')
            ->setParameter('enquiry', $enquiry)
            ->orderBy('e.createdAt', 'ASC')
            ->addOrderBy('e.id', 'ASC');

        if ($by !== null) {
            $query->andWhere('e.business = :business')->setParameter('business', $by);
        }

        /** @var list<LeadNote> */
        return $query->getQuery()->getResult();
    }

    public function insert(LeadNote $note): LeadNote
    {
        $this->save($note);

        return $note;
    }

    public function update(LeadNote $note): LeadNote
    {
        $this->save($note);

        return $note;
    }

    public function delete(LeadNote $note): void
    {
        $this->remove($note);
    }
}
