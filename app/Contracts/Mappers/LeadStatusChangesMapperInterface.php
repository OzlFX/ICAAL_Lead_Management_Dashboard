<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\LeadStatusChange;

/**
 * Sole point of entry for reading and writing the "lead_status_changes"
 * table (each lead's status history).
 *
 * @extends MapperInterface<LeadStatusChange>
 */
interface LeadStatusChangesMapperInterface extends MapperInterface
{
    /**
     * $enquiry's status history, oldest first. With $while, only the rows
     * recorded while the lead was allocated to that business.
     *
     * @return list<LeadStatusChange>
     */
    public function findForEnquiry(Enquiry $enquiry, ?Business $while = null): array;

    public function insert(LeadStatusChange $change): LeadStatusChange;
}
