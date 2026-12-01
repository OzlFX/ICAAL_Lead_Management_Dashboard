<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\AuthSession;
use App\Auth\LeadScope;
use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Data\EnquiryDetails;
use App\Entities\Enquiry;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\InvalidChoiceException;
use App\Mail\MailAddress;
use App\Mail\Messages\LeadReplyEmail;

/**
 * Enquiries: taking them from the public form, showing them as leads to the
 * people allowed to see them (LeadScope), and emailing the client.
 */
final readonly class EnquiryService
{
    public function __construct(
        private EnquiriesMapperInterface $enquiries,
        private HomeImprovementService $homeImprovements,
        private MailerInterface $mailer,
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

    /**
     * Emails the client of lead $enquiryId. A lead outside the scope is "not
     * found", even if it exists.
     *
     * @throws EntityNotFoundException
     */
    public function emailLead(LeadScope $scope, AuthSession $sender, int $enquiryId, string $body): Enquiry
    {
        $enquiry = $this->enquiries->find($enquiryId);

        if ($enquiry === null || ! $scope->canSee($enquiry)) {
            throw EntityNotFoundException::for(Enquiry::class, $enquiryId);
        }

        $this->mailer->send(LeadReplyEmail::for($enquiry, $body, $this->replyTo($scope, $sender)));

        return $enquiry;
    }

    /**
     * Where the client's reply goes: the business's lead email (its custom
     * address, else the primary contact email), or for Management the
     * sender's own address (with the name on their profile).
     */
    public function replyTo(LeadScope $scope, AuthSession $sender): MailAddress
    {
        $business = $scope->business;

        return $business === null
            ? new MailAddress($sender->user->getEmail(), $sender->profile?->getName())
            : new MailAddress($business->leadEmail(), $business->getName());
    }
}
