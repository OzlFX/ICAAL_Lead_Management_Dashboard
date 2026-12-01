<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Data\BusinessDetails;
use App\Entities\Business;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\InvalidChoiceException;

/**
 * Creating, listing and editing installer businesses. Only Management Super
 * Admins reach it (route middleware "portal.can:management,manage-businesses"),
 * and they may see and change every business.
 */
final readonly class BusinessService
{
    public function __construct(
        private BusinessesMapperInterface $businesses,
        private HomeImprovementService $homeImprovements,
    ) {
    }

    /**
     * @return list<Business> By name.
     */
    public function listBusinesses(): array
    {
        return $this->businesses->findAll();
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
        $business = $this->businesses->findOrFail($id);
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
}
