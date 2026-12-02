<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\LeadNote;

/**
 * A note on a lead as a viewer sees it: the note, its author's name (or
 * "A removed user"), and whether this viewer may edit and delete it (only
 * its author), decided by LeadNoteService.
 */
final readonly class LeadNoteEntry
{
    public function __construct(
        public LeadNote $note,
        public string $author,
        public bool $canManage,
    ) {
    }
}
