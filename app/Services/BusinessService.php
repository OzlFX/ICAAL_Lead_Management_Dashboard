<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\LeadScope;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Data\BusinessDetails;
use App\Entities\Business;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\InvalidChoiceException;

/**
 * Creating, listing, editing, archiving and restoring installer businesses
 * (the Installers page). Only Management Super Admins and Admins reach it
 * (route middleware "portal.can:management,manage-businesses"), and they may
 * see and change every business.
 */
final readonly class BusinessService
{
    public function __construct(
        private BusinessesMapperInterface $businesses,
        private HomeImprovementService $homeImprovements,
        private EnquiryService $enquiries,
        private UserService $users,
    ) {
    }

    /**
     * Every business that isn't archived.
     *
     * @return list<Business> By name.
     */
    public function listBusinesses(?int $limit = null): array
    {
        return $this->businesses->findAllActive($limit);
    }

    /**
     * Every archived business, most recently archived first.
     *
     * @return list<Business>
     */
    public function listArchivedBusinesses(): array
    {
        return $this->businesses->findAllArchived();
    }

    /**
     * Brings archived business $id back. Its leads stay where they are (they
     * went back to Unallocated when it was archived), and the accounts
     * archived with it stay disabled until they're enabled from its users.
     *
     * @throws EntityNotFoundException unless $id is an archived business
     */
    public function restoreBusiness(string $id): Business
    {
        $business = $this->businesses->findArchived($id) ?? throw EntityNotFoundException::for(Business::class, $id);

        $business->restore();

        return $this->businesses->update($business);
    }

    /**
     * "Delete" on the Installers page: archives business $id. Every lead
     * allocated to it goes back to Unallocated (recorded in its history as
     * done by $by's user), and every account connected to it is archived
     * (or, if it has other access, loses this business). The business row
     * stays, so the leads' history, notes and sent emails keep its name.
     *
     * @return array{leads: int, archived: int, accessRemoved: int}
     *
     * @throws EntityNotFoundException for an unknown or already archived business
     */
    public function archiveBusiness(string $id, LeadScope $by): array
    {
        $business = $this->activeBusiness($id);

        $leads = $this->enquiries->unassignAllFrom($business, $by);
        $accounts = $this->users->archiveAccountsOf($business);

        $business->archive();
        $this->businesses->update($business);

        return ['leads' => $leads, ...$accounts];
    }

    /**
     * @throws InvalidChoiceException for an unknown type
     */
    public function createBusiness(BusinessDetails $details): Business
    {
        return $this->businesses->insert(new Business(
            $details->name,
            $details->primaryContactName,
            $details->primaryContactEmail,
            $details->phone,
            $details->address,
            $details->postcode,
            $this->homeImprovements->choose($details->typeId, 'typeId'),
        ));
    }

    /**
     * Business settings: the address replies to lead emails go to. Null or
     * blank goes back to the primary contact email. Called only with the
     * signed-in admin's own business (AuthService::ownBusiness()).
     */
    public function changeLeadEmail(Business $business, ?string $email): Business
    {
        $business->changeLeadEmail($email);

        return $this->businesses->update($business);
    }

    /**
     * @throws EntityNotFoundException
     * @throws InvalidChoiceException for an unknown type
     */
    public function updateBusiness(string $id, BusinessDetails $details): Business
    {
        $business = $this->activeBusiness($id);
        $type = $this->homeImprovements->choose($details->typeId, 'typeId');

        $business->changeDetails(
            $details->name,
            $details->primaryContactName,
            $details->primaryContactEmail,
            $details->phone,
            $details->address,
            $details->postcode,
        );
        $business->changeType($type);

        return $this->businesses->update($business);
    }

    /**
     * @throws EntityNotFoundException for an unknown or archived business
     */
    public function activeBusiness(string $id): Business
    {
        return $this->businesses->findActive($id) ?? throw EntityNotFoundException::for(Business::class, $id);
    }
}
