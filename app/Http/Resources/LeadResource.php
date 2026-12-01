<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\Enquiry;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An enquiry shown on the Leads page.
 *
 * @property-read Enquiry $resource
 */
final class LeadResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId(),
            'name' => $this->resource->getName(),
            'email' => $this->resource->getEmail(),
            'phone' => $this->resource->getPhone(),
            'homeImprovement' => new HomeImprovementResource($this->resource->getHomeImprovement()),
            'details' => $this->resource->getDetails(),
            'createdAt' => $this->formatDate($this->resource->getCreatedAt()),
        ];
    }
}
