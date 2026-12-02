<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\LeadNoteEntry;
use App\Auth\LeadScope;
use App\Contracts\Mappers\LeadNotesMapperInterface;
use App\Entities\Enquiry;
use App\Entities\LeadNote;
use App\Exceptions\EntityNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;
use LogicException;

/**
 * Notes on leads. The installer business a lead is allocated to adds them;
 * each note stays with the business that wrote it, so a business never sees
 * another's notes. Only a note's author may edit or delete it. Management
 * reads every note but adds, edits and deletes none.
 *
 * Every call first checks the lead (and note) is inside the caller's
 * LeadScope: anything outside it is "not found".
 */
final readonly class LeadNoteService
{
    public const string REMOVED_USER = 'A removed user';

    public function __construct(
        private EnquiryService $enquiries,
        private LeadNotesMapperInterface $notes,
        private ProfileService $profiles,
    ) {
    }

    /**
     * Lead $enquiryId's notes as the scope may see them, oldest first.
     *
     * @return list<LeadNoteEntry>
     *
     * @throws EntityNotFoundException for a lead outside the scope
     */
    public function notesFor(LeadScope $scope, int $enquiryId): array
    {
        $enquiry = $this->enquiries->visibleLead($scope, $enquiryId);

        /** @var array<string, string> $names Display name per user id, looked up once each. */
        $names = [];

        return array_map(
            fn (LeadNote $note): LeadNoteEntry => $this->entry($scope, $note, $names),
            $this->notes->findForEnquiry($enquiry, $scope->limitedToBusiness()),
        );
    }

    /**
     * Adds a note to lead $enquiryId, written by the scope's user for their
     * business.
     *
     * @throws AuthorizationException when the scope may not add notes
     * @throws EntityNotFoundException for a lead outside the scope
     */
    public function add(LeadScope $scope, int $enquiryId, string $body): LeadNoteEntry
    {
        $this->ensureCanWrite($scope);

        $enquiry = $this->enquiries->visibleLead($scope, $enquiryId);
        $business = $scope->business ?? throw new LogicException('Only a business can add notes.');

        return $this->entry($scope, $this->notes->insert(new LeadNote($enquiry, $business, $scope->user, $body)));
    }

    /**
     * The author changes the text of note $noteId on lead $enquiryId.
     *
     * @throws AuthorizationException when the scope may not write notes, or it's someone else's note
     * @throws EntityNotFoundException for a lead or note outside the scope
     */
    public function edit(LeadScope $scope, int $enquiryId, int $noteId, string $body): LeadNoteEntry
    {
        $note = $this->ownNote($scope, $enquiryId, $noteId);
        $note->edit($body);

        return $this->entry($scope, $this->notes->update($note));
    }

    /**
     * The author deletes note $noteId on lead $enquiryId, for good.
     *
     * @throws AuthorizationException when the scope may not write notes, or it's someone else's note
     * @throws EntityNotFoundException for a lead or note outside the scope
     */
    public function delete(LeadScope $scope, int $enquiryId, int $noteId): void
    {
        $this->notes->delete($this->ownNote($scope, $enquiryId, $noteId));
    }

    /**
     * Note $noteId on lead $enquiryId, which the scope's user wrote: 404 for
     * a note they can't see (another lead's, another business's), 403 for a
     * colleague's.
     */
    private function ownNote(LeadScope $scope, int $enquiryId, int $noteId): LeadNote
    {
        $this->ensureCanWrite($scope);

        $note = $this->visibleNote($scope, $this->enquiries->visibleLead($scope, $enquiryId), $noteId);

        if (! $note->isWrittenBy($scope->user)) {
            throw new AuthorizationException('You can only change your own notes.');
        }

        return $note;
    }

    private function visibleNote(LeadScope $scope, Enquiry $enquiry, int $noteId): LeadNote
    {
        $note = $this->notes->find($noteId);
        $business = $scope->limitedToBusiness();

        if (
            $note === null
            || $note->getEnquiry()->getId() !== $enquiry->getId()
            || ($business !== null && ! $business->is($note->getBusiness()))
        ) {
            throw EntityNotFoundException::for(LeadNote::class, $noteId);
        }

        return $note;
    }

    private function ensureCanWrite(LeadScope $scope): void
    {
        if (! $scope->canAddNotes) {
            throw new AuthorizationException("You can't write notes on leads.");
        }
    }

    /**
     * @param array<string, string> $names Display names already looked up, by user id.
     */
    private function entry(LeadScope $scope, LeadNote $note, array &$names = []): LeadNoteEntry
    {
        $author = $note->getAuthor();

        return new LeadNoteEntry(
            $note,
            $author === null
                ? self::REMOVED_USER
                : ($names[(string) $author->getId()] ??= $this->profiles->displayName($author)),
            $scope->canAddNotes && $note->isWrittenBy($scope->user),
        );
    }
}
