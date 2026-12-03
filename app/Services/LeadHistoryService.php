<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\LeadHistoryEntry;
use App\Auth\LeadScope;
use App\Contracts\Mappers\LeadStatusChangesMapperInterface;
use App\Contracts\Mappers\PortalsMapperInterface;
use App\Entities\Enquiry;
use App\Entities\LeadStatusChange;
use App\Enums\LeadStatusType;

/**
 * Each lead's status history: recording every status it's given, and
 * showing it to a viewer, limited by their LeadScope (installers only see
 * the time the lead was theirs; Management's people show as "ICAAL").
 *
 * EnquiryService checks the viewer may see the lead before asking.
 */
final readonly class LeadHistoryService
{
    public const string ENQUIRY_FORM = 'Enquiry form';

    public const string NOT_RECORDED = 'Not recorded';

    public const string ICAAL = 'ICAAL';

    public const string REMOVED_USER = 'A removed user';

    public function __construct(
        private LeadStatusChangesMapperInterface $changes,
        private ProfileService $profiles,
        private PortalsMapperInterface $portals,
    ) {
    }

    /**
     * Records $enquiry's current status (and business), set by $by's user in
     * their portal, or by the public enquiry form when $by is null.
     */
    public function record(Enquiry $enquiry, ?LeadScope $by = null): void
    {
        $this->changes->insert(new LeadStatusChange(
            $enquiry,
            $by?->user,
            $by === null ? null : $this->portals->findOrFail($by->portal->value),
        ));
    }

    /**
     * $enquiry's history as $viewer may see it, oldest first.
     *
     * @return list<LeadHistoryEntry>
     */
    public function entriesFor(LeadScope $viewer, Enquiry $enquiry): array
    {
        /** @var array<string, string> $names Display name per user id, looked up once each. */
        $names = [];

        return array_map(
            function (LeadStatusChange $change) use ($viewer, &$names): LeadHistoryEntry {
                return new LeadHistoryEntry($change, $this->changedBy($viewer, $change, $names));
            },
            $this->changes->findForEnquiry($enquiry, $viewer->limitedToBusiness()),
        );
    }

    /**
     * @param array<string, string> $names
     */
    private function changedBy(LeadScope $viewer, LeadStatusChange $change, array &$names): string
    {
        $user = $change->getChangedBy();

        if ($change->portalType() === null && $user === null) {
            // The enquiry form, or a status that was set before history was kept.
            return $change->statusType() === LeadStatusType::Unallocated ? self::ENQUIRY_FORM : self::NOT_RECORDED;
        }

        if (! $viewer->seesWhoMade($change)) {
            return self::ICAAL;
        }

        if ($user === null) {
            return self::REMOVED_USER;
        }

        return $names[(string) $user->getId()] ??= $this->profiles->displayName($user);
    }

}
