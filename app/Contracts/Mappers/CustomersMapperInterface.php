<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Customer;

/**
 * Sole point of entry for reading and writing the "customers" table.
 *
 * @extends MapperInterface<Customer>
 */
interface CustomersMapperInterface extends MapperInterface
{
    public function insert(Customer $customer): Customer;

    public function update(Customer $customer): Customer;

    public function delete(Customer $customer): void;
}
