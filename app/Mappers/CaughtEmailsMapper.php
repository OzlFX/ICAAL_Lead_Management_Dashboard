<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Entities\CaughtEmail;

/**
 * @extends AbstractMapper<CaughtEmail>
 */
final class CaughtEmailsMapper extends AbstractMapper implements CaughtEmailsMapperInterface
{
    protected function entityClass(): string
    {
        return CaughtEmail::class;
    }

    protected function defaultOrder(): array
    {
        return ['id' => 'DESC'];
    }

    public function findLatest(int $limit): array
    {
        /** @var list<CaughtEmail> */
        return $this->select('e')
            ->orderBy('e.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function insert(CaughtEmail $email): CaughtEmail
    {
        $this->save($email);

        return $email;
    }

    public function delete(CaughtEmail $email): void
    {
        $this->remove($email);
    }

    public function deleteAll(): int
    {
        return $this->removeAll();
    }
}
