<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\LeadHistoryEntry;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of a lead's status history (details popup).
 *
 * @property LeadHistoryEntry $resource
 */
final class LeadHistoryEntryResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array{
     *     id: int|null,
     *     status: array{slug: string, label: string},
     *     business: array{id: string|null, name: string}|null,
     *     changedBy: string,
     *     changedAt: string|null
     * }
     */
    public function toArray(Request $request): array
    {
        $change = $this->resource->change;
        $status = $change->statusType();
        $business = $change->getBusiness();

        return [
            'id' => $change->getId(),
            'status' => ['slug' => $status->slug(), 'label' => $status->label()],
            'business' => $business === null ? null : ['id' => $business->getId(), 'name' => $business->getName()],
            'changedBy' => $this->resource->changedBy,
            'changedAt' => $this->formatDate($change->getCreatedAt()),
        ];
    }
}
