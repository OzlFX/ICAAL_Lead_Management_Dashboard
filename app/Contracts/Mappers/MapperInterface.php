<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

/**
 * Read operations every mapper provides.
 *
 * Write operations are declared on each entity's own mapper interface so
 * they can be type-hinted to that entity (PHP does not allow narrowing a
 * parameter type in a child interface).
 *
 * @template T of object
 */
interface MapperInterface
{
    /**
     * @return T|null
     */
    public function find(int|string $id): ?object;

    /**
     * @return T
     *
     * @throws \App\Exceptions\EntityNotFoundException
     */
    public function findOrFail(int|string $id): object;

    /**
     * @return list<T>
     */
    public function findAll(): array;

    public function count(): int;
}
