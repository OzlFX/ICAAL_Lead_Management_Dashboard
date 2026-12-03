<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\LeadStatusChange;
use App\Entities\User;
use App\Enums\Ability;
use App\Enums\LeadStatusType;
use App\Enums\PortalType;

/**
 * Which enquiries (leads) a signed-in user sees in a portal. Every Leads
 * request goes through this, on the server:
 *
 * | Portal       | Sees                                                     |
 * |--------------|----------------------------------------------------------|
 * | Management   | every enquiry                                            |
 * | Installer    | only enquiries Management allocated to their business    |
 * |              | (nothing if they have no business)                       |
 *
 * Management may allocate them ($canAllocate) and reject them; the installer
 * business they are allocated to may move them on to In Progress, Won or
 * Lost ($statusChoices). A Rejected lead can only be changed by someone who
 * may reject (canChangeStatusOf()).
 */
final readonly class LeadScope
{
    private function __construct(
        public PortalType $portal,
        public ?Business $business,
        public bool $canAllocate,
        /** @var list<LeadStatusType> */
        public array $statusChoices,
        /** Who is looking: recorded as the person behind any change they make. */
        public User $user,
        /** Whether they may add notes to the leads they see (installer business). */
        public bool $canAddNotes,
        /** Whether they may create, edit and delete leads (Management). */
        public bool $canManage,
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

        return new self(
            $portal,
            $portal === PortalType::Installer ? $permission->getBusiness() : null,
            Ability::AllocateLeads->allows($permission),
            Ability::UpdateLeadStatus->allows($permission) ? LeadStatusType::choicesIn($portal) : [],
            $session->user,
            Ability::AddLeadNotes->allows($permission),
            Ability::ManageLeads->allows($permission),
        );
    }

    public function seesEverything(): bool
    {
        return $this->portal === PortalType::Management;
    }

    public function canSee(Enquiry $enquiry): bool
    {
        return $this->seesEverything()
            || ($this->business !== null && $this->business->is($enquiry->getBusiness()));
    }

    public function canUpdateStatus(): bool
    {
        return $this->statusChoices !== [];
    }

    /**
     * Statuses this scope may not move a lead out of: Rejected, unless it
     * may reject leads itself.
     *
     * @return list<LeadStatusType>
     */
    public function lockedStatuses(): array
    {
        return in_array(LeadStatusType::Rejected, $this->statusChoices, true) ? [] : [LeadStatusType::Rejected];
    }

    /**
     * Whether this scope may change the status of $enquiry (which it can see).
     */
    public function canChangeStatusOf(Enquiry $enquiry): bool
    {
        return $this->canUpdateStatus() && ! in_array($enquiry->statusType(), $this->lockedStatuses(), true);
    }

    /**
     * Which of a visible lead's per-business records (status history,
     * notes) this scope sees: null for all of them (Management), else only
     * this business's (from while the lead was allocated to it). An
     * installer never sees another business's time with a lead.
     */
    public function limitedToBusiness(): ?Business
    {
        return $this->seesEverything() ? null : $this->business;
    }

    /**
     * Whether this scope is shown who made $change. Installers see their
     * own business's people, but changes made in the Management portal show
     * as ICAAL.
     */
    public function seesWhoMade(LeadStatusChange $change): bool
    {
        return $this->seesEverything() || $change->portalType() !== PortalType::Management;
    }
}
