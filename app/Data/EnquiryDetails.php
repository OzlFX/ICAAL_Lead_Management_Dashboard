<?php

declare(strict_types=1);

namespace App\Data;

use App\Entities\Enquiry;

/**
 * A lead's details: what the public enquiry form sends (SubmitEnquiryRequest)
 * or what Management enters on the Leads page (SaveLeadRequest). The contact
 * details become the customer; the rest is the enquiry.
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
        /** The public form never sets it; Management chooses it on the Leads page. */
        public string $source = Enquiry::SOURCE_ENQUIRY_FORM,
    ) {
    }
}
