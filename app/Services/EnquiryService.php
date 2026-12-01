<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\LeadScope;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Data\EnquiryDetails;
use App\Entities\Enquiry;
use App\Exceptions\InvalidChoiceException;

/**
 * Enquiries: taking them from the public form, and showing them as leads to
 * the people allowed to see them (LeadScope).
 */
final readonly class EnquiryService
{
    public function __construct(
        private EnquiriesMapperInterface $enquiries,
        private HomeImprovementService $homeImprovements,
    ) {
    }

    /**
     * @throws InvalidChoiceException for an unknown home improvement
     */
    public function submit(EnquiryDetails $details): Enquiry
    {
        return $this->enquiries->insert(new Enquiry(
            $details->name,
            $details->email,
            $details->phone,
            $this->homeImprovements->choose($details->homeImprovementId, 'homeImprovementId'),
            $details->details,
        ));
    }

    /**
     * The leads this scope may see, newest first.
     *
     * @return list<Enquiry>
     */
    public function leadsFor(LeadScope $scope): array
    {
        if ($scope->seesEverything()) {
            return $this->enquiries->findNewestFirst();
        }

        $type = $scope->homeImprovement();

        return $type === null ? [] : $this->enquiries->findForHomeImprovement($type);
    }
}
