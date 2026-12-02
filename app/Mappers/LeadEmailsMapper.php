<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\LeadEmailsMapperInterface;
use App\Entities\Business;
use App\Entities\LeadEmail;

/**
 * @extends AbstractMapper<LeadEmail>
 */
final class LeadEmailsMapper extends AbstractMapper implements LeadEmailsMapperInterface
{
    protected function entityClass(): string
    {
        return LeadEmail::class;
    }

    public function findSentBy(Business $business, ?int $limit = null): array
    {
        $query = $this->select('e')
            ->addSelect('u')
            ->leftJoin('e.sentBy', 'u')
            ->where('e.business = :business')
            ->setParameter('business', $business)
            ->orderBy('e.createdAt', 'DESC')
            ->addOrderBy('e.id', 'DESC');

        if ($limit !== null) {
            $query->setMaxResults($limit);
        }

        /** @var list<LeadEmail> */
        return $query->getQuery()->getResult();
    }

    public function insert(LeadEmail $email): LeadEmail
    {
        $this->save($email);

        return $email;
    }
}
