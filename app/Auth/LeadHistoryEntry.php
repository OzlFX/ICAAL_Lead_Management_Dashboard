<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\LeadStatusChange;

/**
 * One row of a lead's status history as a given viewer sees it: the change,
 * and who made it in words they may see (a name, "ICAAL", "Enquiry form",
 * …), decided by LeadHistoryService with the viewer's LeadScope.
 */
final readonly class LeadHistoryEntry
{
    public function __construct(
        public LeadStatusChange $change,
        public string $changedBy,
    ) {
    }
}
