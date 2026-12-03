<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\AuthSession;
use App\Auth\LeadHistoryEntry;
use App\Auth\LeadScope;
use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\CustomersMapperInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Contracts\Mappers\LeadStatusesMapperInterface;
use App\Data\EnquiryDetails;
use App\Data\LeadFilters;
use App\Entities\Business;
use App\Entities\Customer;
use App\Entities\Enquiry;
use App\Entities\LeadStatus;
use App\Enums\LeadStatusType;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\InvalidChoiceException;
use App\Mail\MailAddress;
use App\Mail\Messages\LeadReplyEmail;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Enquiries: taking them from the public form, Management adding, editing
 * and deleting them, showing them as leads to the people allowed to see them
 * (LeadScope), allocating them to installer businesses, changing their
 * status (each change goes into the lead's history), and emailing the client.
 *
 * There is one customer per email address (stored in lower case). A new
 * enquiry whose email is already known goes to that customer:
 * - from the public form, the customer's stored details are kept (anyone can
 *   type any email there, so it never changes someone else's details);
 * - from Management's Add lead, the details typed in update the customer.
 */
final readonly class EnquiryService
{
    public function __construct(
        private EnquiriesMapperInterface $enquiries,
        private CustomersMapperInterface $customers,
        private LeadStatusesMapperInterface $statuses,
        private BusinessesMapperInterface $businesses,
        private HomeImprovementService $homeImprovements,
        private MailerInterface $mailer,
        private LeadHistoryService $history,
        private LeadEmailLogService $emailLog,
    ) {
    }

    /**
     * Stores the enquiry as an Unallocated lead, for the customer with the
     * sender's email (their stored details unchanged) or, if there's none,
     * a new customer made from the sender's details.
     *
     * @throws InvalidChoiceException for an unknown home improvement
     */
    public function submit(EnquiryDetails $details): Enquiry
    {
        return $this->store($details);
    }

    /**
     * Management's "Add lead": a lead with the source they chose,
     * Unallocated, then assigned to $businessId if given. Both are recorded
     * in its history as done by $scope's user. A customer who already has
     * the email gets the contact details typed in; otherwise a new customer
     * is made.
     *
     * @throws AuthorizationException when the scope may not manage leads
     * @throws InvalidChoiceException for an unknown home improvement or business
     */
    public function createLead(LeadScope $scope, EnquiryDetails $details, ?string $businessId): Enquiry
    {
        $this->assertCanManage($scope);
        $business = $businessId === null ? null : $this->activeBusiness($businessId);
        $enquiry = $this->store($details, $scope, updateKnownCustomer: true);

        if ($business !== null) {
            $enquiry->allocate($business, $this->status(LeadStatusType::Allocated));
            $this->saveStatusChange($enquiry, $scope);
        }

        return $enquiry;
    }

    /**
     * Management's "Edit": the customer's contact details, the home
     * improvement, source and message. Its status and business stay as they
     * are (those change through Assign, Reject and Update status).
     *
     * Contact details belong to the customer, so they change on every one of
     * that customer's leads. Changing the email to one another customer
     * already has moves the lead to that customer, who gets the details typed
     * in; the old customer is deleted if no lead is left with them.
     *
     * @throws AuthorizationException when the scope may not manage leads
     * @throws EntityNotFoundException for a lead outside the scope
     * @throws InvalidChoiceException for an unknown home improvement
     */
    public function updateLead(LeadScope $scope, int $enquiryId, EnquiryDetails $details): Enquiry
    {
        $this->assertCanManage($scope);
        $enquiry = $this->visibleLead($scope, $enquiryId);
        $homeImprovement = $this->homeImprovements->choose($details->homeImprovementId, 'homeImprovementId');

        $previous = $enquiry->getCustomer();
        $known = $this->customers->findByEmail(Customer::normaliseEmail($details->email));
        $customer = $known ?? $previous;

        $this->changeContactDetails($customer, $details);
        $enquiry->changeCustomer($customer);
        $enquiry->changeDetails($homeImprovement, $details->source, $details->details);
        $this->enquiries->update($enquiry);

        if ($customer !== $previous) {
            $this->deleteIfUnused($previous);
        }

        return $enquiry;
    }

    /**
     * Management's "Delete": removes the lead for good, with its status
     * history, notes and sent-email records, and its customer too unless
     * they have other leads.
     *
     * @throws AuthorizationException when the scope may not manage leads
     * @throws EntityNotFoundException for a lead outside the scope
     */
    public function deleteLead(LeadScope $scope, int $enquiryId): void
    {
        $this->assertCanManage($scope);
        $enquiry = $this->visibleLead($scope, $enquiryId);
        $customer = $enquiry->getCustomer();

        $this->enquiries->delete($enquiry);
        $this->deleteIfUnused($customer);
    }

    /**
     * The leads this scope may see, newest first (at most $limit when given),
     * only those with $status when given (the Leads page's status filter).
     * The filter only ever narrows the scope.
     *
     * @return list<Enquiry>
     */
    public function leadsFor(LeadScope $scope, ?int $limit = null, ?LeadFilters $filters = null): array
    {
        if ($scope->seesEverything()) {
            return $this->enquiries->findNewestFirst($limit, $filters);
        }

        return $scope->business === null ? [] : $this->enquiries->findAllocatedTo($scope->business, $limit, $filters);
    }

    /**
     * The leads allocated to $business, newest first (the Installers page's
     * details popup), as far as the scope may see them: Management sees
     * them all, an installer only their own business's.
     *
     * @return list<Enquiry>
     */
    public function leadsAllocatedTo(LeadScope $scope, Business $business): array
    {
        if (! $scope->seesEverything() && ! $business->is($scope->business)) {
            return [];
        }

        return $this->enquiries->findAllocatedTo($business);
    }

    /**
     * The sources of the leads this scope may see, A–Z (the Leads page's
     * Source filter): never one that only another business's leads have.
     *
     * @return list<string>
     */
    public function sourcesFor(LeadScope $scope): array
    {
        if ($scope->seesEverything()) {
            return $this->enquiries->findSources();
        }

        return $scope->business === null ? [] : $this->enquiries->findSources($scope->business);
    }

    /**
     * Allocates lead $enquiryId to business $businessId (status: Allocated),
     * or takes the allocation away when $businessId is null (status:
     * Unallocated). Choosing the business it already has changes nothing,
     * so the status that business gave it (e.g. Won) is kept, unless the
     * lead was Rejected: assigning it again brings it back.
     *
     * @throws AuthorizationException when the scope may not allocate leads
     * @throws EntityNotFoundException for a lead outside the scope
     * @throws InvalidChoiceException for an unknown business
     */
    public function allocate(LeadScope $scope, int $enquiryId, ?string $businessId): Enquiry
    {
        if (! $scope->canAllocate) {
            throw new AuthorizationException("You can't assign leads.");
        }

        $enquiry = $this->visibleLead($scope, $enquiryId);
        $current = $enquiry->getBusiness();
        $rejected = $enquiry->statusType() === LeadStatusType::Rejected;

        if ($businessId === null) {
            if ($current === null && ! $rejected) {
                return $enquiry;
            }

            $enquiry->allocate(null, $this->status(LeadStatusType::Unallocated));
        } else {
            $business = $this->activeBusiness($businessId);

            if ($business->is($current) && ! $rejected) {
                return $enquiry;
            }

            $enquiry->allocate($business, $this->status(LeadStatusType::Allocated));
        }

        return $this->saveStatusChange($enquiry, $scope);
    }

    /**
     * Takes every lead allocated to $business away from it (status:
     * Unallocated), recorded in each lead's history as done by $by's user.
     * Used when a business is archived.
     *
     * @return int How many leads were unassigned.
     */
    public function unassignAllFrom(Business $business, LeadScope $by): int
    {
        $leads = $this->enquiries->findAllocatedTo($business);

        foreach ($leads as $enquiry) {
            $enquiry->allocate(null, $this->status(LeadStatusType::Unallocated));
            $this->saveStatusChange($enquiry, $by);
        }

        return count($leads);
    }

    /**
     * Gives lead $enquiryId one of the statuses the scope may choose
     * ($scope->statusChoices): Management rejects it; the installer business
     * it's allocated to moves it on to In Progress, Won or Lost.
     *
     * @throws AuthorizationException when the scope may not update statuses,
     *                                or not this lead's (it was Rejected)
     * @throws EntityNotFoundException for a lead outside the scope
     * @throws InvalidChoiceException for a status the scope may not choose
     */
    public function changeStatus(LeadScope $scope, int $enquiryId, LeadStatusType $status): Enquiry
    {
        if (! $scope->canUpdateStatus()) {
            throw new AuthorizationException("You can't update lead statuses.");
        }

        $enquiry = $this->visibleLead($scope, $enquiryId);

        if (! $scope->canChangeStatusOf($enquiry)) {
            throw new AuthorizationException("This lead was rejected, so its status can't be changed.");
        }

        if (! in_array($status, $scope->statusChoices, true)) {
            throw InvalidChoiceException::for('status', self::statusChoiceMessage($scope->statusChoices));
        }

        $enquiry->changeStatus($this->status($status));

        return $this->saveStatusChange($enquiry, $scope);
    }

    /**
     * E.g. "Choose In Progress, Won or Lost."
     *
     * @param non-empty-list<LeadStatusType> $choices
     */
    private static function statusChoiceMessage(array $choices): string
    {
        $labels = array_map(static fn (LeadStatusType $s): string => $s->label(), $choices);
        $last = array_pop($labels);

        return 'Choose ' . ($labels === [] ? $last : implode(', ', $labels) . " or {$last}") . '.';
    }

    /**
     * Emails the client of lead $enquiryId. A lead outside the scope is "not
     * found", even if it exists.
     *
     * @throws EntityNotFoundException
     */
    public function emailLead(LeadScope $scope, AuthSession $sender, int $enquiryId, string $body): Enquiry
    {
        $enquiry = $this->visibleLead($scope, $enquiryId);

        $message = LeadReplyEmail::for($enquiry, $body, $this->senderAddress($scope, $sender));
        $this->mailer->send($message);
        // Only once it's been handed to the mailer: a failed send isn't recorded.
        $this->emailLog->record($scope, $enquiry, $message, $body);

        return $enquiry;
    }

    /**
     * The address emails to clients are sent from (and so where their
     * replies go): the business's sender email (its custom lead email, else
     * the primary contact email), or for Management the user's own address
     * (with the name on their profile).
     */
    public function senderAddress(LeadScope $scope, AuthSession $sender): MailAddress
    {
        $business = $scope->business;

        return $business === null
            ? new MailAddress($sender->user->getEmail(), $sender->profile?->getName())
            : new MailAddress($business->leadEmail(), $business->getName());
    }

    /**
     * Lead $enquiryId's status history, oldest first, as far as the scope
     * may see it (installers: only while it was theirs). A lead outside the
     * scope is "not found".
     *
     * @return list<LeadHistoryEntry>
     *
     * @throws EntityNotFoundException
     */
    public function historyFor(LeadScope $scope, int $enquiryId): array
    {
        return $this->history->entriesFor($scope, $this->visibleLead($scope, $enquiryId));
    }

    /**
     * Saves $enquiry's new status (and business) and records it, made by
     * $scope's user, in its history.
     */
    private function saveStatusChange(Enquiry $enquiry, LeadScope $scope): Enquiry
    {
        $this->enquiries->update($enquiry);
        $this->history->record($enquiry, $scope);

        return $enquiry;
    }

    /**
     * Lead $enquiryId, if the scope may see it. Every action on one lead
     * starts here.
     *
     * @throws EntityNotFoundException for a missing lead or one outside the scope
     */
    public function visibleLead(LeadScope $scope, int $enquiryId): Enquiry
    {
        $enquiry = $this->enquiries->find($enquiryId);

        if ($enquiry === null || ! $scope->canSee($enquiry)) {
            throw EntityNotFoundException::for(Enquiry::class, $enquiryId);
        }

        return $enquiry;
    }

    /**
     * An Unallocated lead from $details, recorded in its history (as done by
     * $by's user, or the enquiry form when null), for the customer with
     * $details' email or a new one. A known customer's details are replaced
     * by $details only when $updateKnownCustomer (Management, not the public
     * form).
     *
     * @throws InvalidChoiceException for an unknown home improvement
     */
    private function store(EnquiryDetails $details, ?LeadScope $by = null, bool $updateKnownCustomer = false): Enquiry
    {
        $homeImprovement = $this->homeImprovements->choose($details->homeImprovementId, 'homeImprovementId');
        $customer = $this->customers->findByEmail(Customer::normaliseEmail($details->email));

        if ($customer === null) {
            $customer = $this->customers->insert(new Customer(
                $details->name,
                $details->email,
                $details->phone,
                $details->address,
                $details->postcode,
            ));
        } elseif ($updateKnownCustomer) {
            $this->changeContactDetails($customer, $details);
        }

        $enquiry = $this->enquiries->insert(new Enquiry(
            $customer,
            $homeImprovement,
            $this->status(LeadStatusType::Unallocated),
            $details->source,
            $details->details,
        ));
        $this->history->record($enquiry, $by);

        return $enquiry;
    }

    private function changeContactDetails(Customer $customer, EnquiryDetails $details): void
    {
        $customer->changeDetails($details->name, $details->email, $details->phone, $details->address, $details->postcode);
        $this->customers->update($customer);
    }

    /**
     * Deletes $customer once no lead is left with them.
     */
    private function deleteIfUnused(Customer $customer): void
    {
        if (! $this->enquiries->existsForCustomer($customer)) {
            $this->customers->delete($customer);
        }
    }

    /**
     * @throws AuthorizationException
     */
    private function assertCanManage(LeadScope $scope): void
    {
        if (! $scope->canManage) {
            throw new AuthorizationException("You can't add, edit or delete leads.");
        }
    }

    /**
     * @throws InvalidChoiceException unless $id is an active business
     */
    private function activeBusiness(string $id): Business
    {
        return $this->businesses->findActive($id)
            ?? throw InvalidChoiceException::for('business_id', 'Choose a business from the list.');
    }

    private function status(LeadStatusType $type): LeadStatus
    {
        return $this->statuses->findOrFail($type->value);
    }
}
