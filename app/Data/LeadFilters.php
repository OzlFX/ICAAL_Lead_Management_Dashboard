<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\LeadStatusType;

/**
 * The Leads page's filters (?status=, ?source=), built by ListLeadsRequest.
 * Each one only narrows the leads the caller's LeadScope allows; null means
 * "any".
 */
final readonly class LeadFilters
{
    public function __construct(
        public ?LeadStatusType $status = null,
        public ?string $source = null,
    ) {
    }
}
