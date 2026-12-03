<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\Business;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Business $resource
 */
final class BusinessResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId(),
            'businessName' => $this->resource->getName(),
            'primaryContactName' => $this->resource->getPrimaryContactName(),
            'primaryContactEmail' => $this->resource->getPrimaryContactEmail(),
            'phone' => $this->resource->getPhone(),
            'address' => $this->resource->getAddress(),
            'postcode' => $this->resource->getPostcode(),
            'type' => new HomeImprovementResource($this->resource->getType()),
            // The sender email for emails to clients (null = the primary contact email).
            'customLeadEmail' => $this->resource->getCustomLeadEmail(),
            'leadEmail' => $this->resource->leadEmail(),
            'archived' => $this->resource->isArchived(),
            'archivedAt' => $this->formatDate($this->resource->getArchivedAt()),
        ];
    }
}
