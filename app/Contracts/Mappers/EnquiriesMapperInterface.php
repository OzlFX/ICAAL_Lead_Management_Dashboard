<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Business;
use App\Entities\Customer;
use App\Entities\Enquiry;
use App\Data\LeadFilters;

/**
 * Sole point of entry for reading and writing the "enquiries" table.
 *
 * @extends MapperInterface<Enquiry>
 */
interface EnquiriesMapperInterface extends MapperInterface
{
    /**
     * Every enquiry, newest first (at most $limit when given), only those
     * matching $filters when given.
     *
     * @return list<Enquiry>
     */
    public function findNewestFirst(?int $limit = null, ?LeadFilters $filters = null): array;

    /**
     * Enquiries allocated to $business, newest first (at most $limit when
     * given), only those matching $filters when given.
     *
     * @return list<Enquiry>
     */
    public function findAllocatedTo(Business $business, ?int $limit = null, ?LeadFilters $filters = null): array;

    /**
     * The different sources enquiries have (e.g. "form/site"), A–Z; with
     * $allocatedTo, only among the enquiries allocated to that business.
     *
     * @return list<string>
     */
    public function findSources(?Business $allocatedTo = null): array;

    /**
     * Whether any enquiry belongs to $customer (a customer with none left
     * is deleted).
     */
    public function existsForCustomer(Customer $customer): bool;

    public function insert(Enquiry $enquiry): Enquiry;

    public function update(Enquiry $enquiry): Enquiry;

    /**
     * Deletes the enquiry for good. The database deletes its status history,
     * notes and sent-email records with it (ON DELETE CASCADE).
     */
    public function delete(Enquiry $enquiry): void;
}
