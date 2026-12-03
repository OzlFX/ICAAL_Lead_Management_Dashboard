<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\LeadNote;

/**
 * Sole point of entry for reading and writing the "lead_notes" table.
 *
 * @extends MapperInterface<LeadNote>
 */
interface LeadNotesMapperInterface extends MapperInterface
{
    /**
     * $enquiry's notes, oldest first. With $by, only those that business wrote.
     *
     * @return list<LeadNote>
     */
    public function findForEnquiry(Enquiry $enquiry, ?Business $by = null): array;

    public function insert(LeadNote $note): LeadNote;

    public function update(LeadNote $note): LeadNote;

    public function delete(LeadNote $note): void;
}
