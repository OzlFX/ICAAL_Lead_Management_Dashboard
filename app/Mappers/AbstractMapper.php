<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\MapperInterface;
use App\Exceptions\EntityNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * Shared Doctrine plumbing for every mapper (DRY).
 *
 * Concrete mappers only declare which entity they own and add the queries
 * specific to it. They are the ONLY classes allowed to use the
 * EntityManager.
 *
 * @template T of object
 *
 * @implements MapperInterface<T>
 */
abstract class AbstractMapper implements MapperInterface
{
    public function __construct(protected readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return class-string<T>
     */
    abstract protected function entityClass(): string;

    /**
     * @return T|null
     */
    public function find(int|string $id): ?object
    {
        return $this->entityManager->find($this->entityClass(), $id);
    }

    /**
     * @return T
     */
    public function findOrFail(int|string $id): object
    {
        return $this->find($id) ?? throw EntityNotFoundException::for($this->entityClass(), $id);
    }

    /**
     * @return list<T>
     */
    public function findAll(): array
    {
        return array_values($this->repository()->findBy([], $this->defaultOrder()));
    }

    public function count(): int
    {
        return $this->repository()->count([]);
    }

    /**
     * Ordering used by findAll(). Override per mapper if needed.
     *
     * @return array<string, 'ASC'|'DESC'>
     */
    protected function defaultOrder(): array
    {
        return ['id' => 'ASC'];
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return T|null
     */
    protected function findOneBy(array $criteria): ?object
    {
        return $this->repository()->findOneBy($criteria);
    }

    /**
     * Starts a SELECT query for this mapper's entity, aliased as $alias.
     */
    protected function select(string $alias = 'e'): QueryBuilder
    {
        return $this->entityManager
            ->createQueryBuilder()
            ->select($alias)
            ->from($this->entityClass(), $alias);
    }

    /**
     * INSERT or UPDATE: Doctrine decides based on whether the entity is new.
     *
     * @param T $entity
     */
    protected function save(object $entity): void
    {
        $this->entityManager->persist($entity);
        $this->entityManager->flush();
    }

    /**
     * @param T $entity
     */
    protected function remove(object $entity): void
    {
        $this->entityManager->remove($entity);
        $this->entityManager->flush();
    }

    /**
     * Bulk DELETE of every row for this entity.
     */
    protected function removeAll(): int
    {
        return $this->removeWhere();
    }

    /**
     * Bulk DELETE of rows matching a DQL condition on alias "e", e.g.
     * removeWhere('e.user = :user', ['user' => $user]).
     *
     * Detaches this mapper's loaded entities so the identity map cannot hand
     * back deleted rows. Entities of other types stay managed.
     *
     * @param array<string, mixed> $parameters
     */
    protected function removeWhere(?string $condition = null, array $parameters = []): int
    {
        $query = $this->entityManager
            ->createQueryBuilder()
            ->delete($this->entityClass(), 'e');

        if ($condition !== null) {
            $query->where($condition);
        }

        foreach ($parameters as $name => $value) {
            $query->setParameter($name, $value);
        }

        $deleted = (int) $query->getQuery()->execute();

        $this->detachLoadedEntities();

        return $deleted;
    }

    private function detachLoadedEntities(): void
    {
        $rootClass = $this->entityManager->getClassMetadata($this->entityClass())->rootEntityName;
        $identityMap = $this->entityManager->getUnitOfWork()->getIdentityMap();

        foreach ($identityMap[$rootClass] ?? [] as $entity) {
            $this->entityManager->detach($entity);
        }
    }

    /**
     * @return EntityRepository<T>
     */
    private function repository(): EntityRepository
    {
        return $this->entityManager->getRepository($this->entityClass());
    }
}
