<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\LeadEmail;

/**
 * A sent email as a viewer sees it: the record, and who wrote it in words
 * (their name or email, or "A removed user"), decided by LeadEmailLogService.
 */
final readonly class LeadEmailEntry
{
    public function __construct(
        public LeadEmail $email,
        public string $sentBy,
    ) {
    }
}
