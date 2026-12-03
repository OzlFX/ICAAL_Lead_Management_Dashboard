<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\LeadNoteEntry;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A note on a lead (details popup).
 *
 * @property LeadNoteEntry $resource
 */
final class LeadNoteResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array{
     *     id: int|null,
     *     body: string,
     *     author: string,
     *     business: array{id: string|null, name: string},
     *     createdAt: string|null,
     *     updatedAt: string|null,
     *     canManage: bool
     * }
     */
    public function toArray(Request $request): array
    {
        $note = $this->resource->note;

        return [
            'id' => $note->getId(),
            'body' => $note->getBody(),
            'author' => $this->resource->author,
            'business' => ['id' => $note->getBusiness()->getId(), 'name' => $note->getBusiness()->getName()],
            'createdAt' => $this->formatDate($note->getCreatedAt()),
            // NULL until the author edits it.
            'updatedAt' => $this->formatDate($note->getUpdatedAt()),
            // Edit / Delete buttons: only on the viewer's own notes.
            'canManage' => $this->resource->canManage,
        ];
    }
}
