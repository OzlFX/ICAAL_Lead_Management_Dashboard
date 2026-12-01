<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the public enquiry form sends. Built by SubmitEnquiryRequest.
 */
final readonly class EnquiryDetails
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone,
        public int $homeImprovementId,
        public ?string $details,
    ) {
    }
}
