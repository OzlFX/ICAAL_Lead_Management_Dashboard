<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the public enquiry form sends. Built by SubmitEnquiryRequest. The
 * contact details become a customer; the rest is the enquiry.
 */
final readonly class EnquiryDetails
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone,
        public string $address,
        public string $postcode,
        public int $homeImprovementId,
        public ?string $details,
    ) {
    }
}
