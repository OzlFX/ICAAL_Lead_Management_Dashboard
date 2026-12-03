<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\LeadStatus;

/**
 * Sole point of entry for reading and writing the "lead_statuses" table.
 *
 * @extends MapperInterface<LeadStatus>
 */
interface LeadStatusesMapperInterface extends MapperInterface
{
    public function insert(LeadStatus $status): LeadStatus;
}
