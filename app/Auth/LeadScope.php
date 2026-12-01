<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\HomeImprovement;
use App\Enums\PortalType;

/**
 * Which enquiries (leads) a signed-in user sees in a portal. Every Leads
 * request goes through this, on the server:
 *
 * | Portal       | Sees                                                        |
 * |--------------|-------------------------------------------------------------|
 * | Management   | every enquiry                                               |
 * | Installer    | enquiries whose home improvement is their business's type   |
 * |              | (nothing if they have no business)                          |
 */
final readonly class LeadScope
{
    private function __construct(
        public PortalType $portal,
        public ?Business $business,
    ) {
    }

    /**
     * The scope of $session's user in $portal, or null if they have no
     * access to that portal.
     */
    public static function for(AuthSession $session, PortalType $portal): ?self
    {
        $permission = $session->permissionFor($portal);

        if ($permission === null) {
            return null;
        }

        return new self($portal, $portal === PortalType::Installer ? $permission->getBusiness() : null);
    }

    public function seesEverything(): bool
    {
        return $this->portal === PortalType::Management;
    }

    /**
     * The only home improvement this scope sees, for Installer users; null
     * for Management (everything) or an installer without a business (nothing).
     */
    public function homeImprovement(): ?HomeImprovement
    {
        return $this->business?->getType();
    }

    public function canSee(Enquiry $enquiry): bool
    {
        return $this->seesEverything() || $enquiry->getHomeImprovement()->is($this->homeImprovement());
    }
}
