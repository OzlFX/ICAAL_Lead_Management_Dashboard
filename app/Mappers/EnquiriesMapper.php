<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Entities\Enquiry;
use App\Entities\HomeImprovement;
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

    public function findNewestFirst(): array
    {
        /** @var list<Enquiry> */
        return $this->newestFirst()->getQuery()->getResult();
    }

    public function findForHomeImprovement(HomeImprovement $homeImprovement): array
    {
        /** @var list<Enquiry> */
        return $this->newestFirst()
            ->where('e.homeImprovement = :improvement')
            ->setParameter('improvement', $homeImprovement)
            ->getQuery()
            ->getResult();
    }

    public function insert(Enquiry $enquiry): Enquiry
    {
        $this->save($enquiry);

        return $enquiry;
    }

    private function newestFirst(): QueryBuilder
    {
        return $this->select('e')
            ->addSelect('h')
            ->join('e.homeImprovement', 'h')
            ->orderBy('e.createdAt', 'DESC')
            ->addOrderBy('e.id', 'DESC');
    }
}
