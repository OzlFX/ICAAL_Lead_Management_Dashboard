<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\CustomersMapperInterface;
use App\Entities\Customer;

/**
 * @extends AbstractMapper<Customer>
 */
final class CustomersMapper extends AbstractMapper implements CustomersMapperInterface
{
    protected function entityClass(): string
    {
        return Customer::class;
    }

    protected function defaultOrder(): array
    {
        return ['name' => 'ASC'];
    }

    public function findByEmail(string $email): ?Customer
    {
        return $this->findOneBy(['email' => $email]);
    }

    public function insert(Customer $customer): Customer
    {
        $this->save($customer);

        return $customer;
    }

    public function update(Customer $customer): Customer
    {
        $this->save($customer);

        return $customer;
    }

    public function delete(Customer $customer): void
    {
        $this->remove($customer);
    }
}
