<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Business;
use App\Entities\LeadEmail;

/**
 * Sole point of entry for reading and writing the "lead_emails" table.
 *
 * @extends MapperInterface<LeadEmail>
 */
interface LeadEmailsMapperInterface extends MapperInterface
{
    /**
     * Emails $business sent to leads' customers, newest first (at most
     * $limit when given).
     *
     * @return list<LeadEmail>
     */
    public function findSentBy(Business $business, ?int $limit = null): array;

    public function insert(LeadEmail $email): LeadEmail;
}
