<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The Business settings page: the business's details (read-only) and the
 * address replies to its lead emails go to.
 *
 * @property-read Business $resource
 */
final class BusinessSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'businessName' => $this->resource->getName(),
            'type' => new HomeImprovementResource($this->resource->getType()),
            'primaryContactName' => $this->resource->getPrimaryContactName(),
            'primaryContactEmail' => $this->resource->getPrimaryContactEmail(),
            'phone' => $this->resource->getPhone(),
            'address' => $this->resource->getAddress(),
            'postcode' => $this->resource->getPostcode(),
            // null = "use the primary contact email"
            'customLeadEmail' => $this->resource->getCustomLeadEmail(),
            'leadEmail' => $this->resource->leadEmail(),
        ];
    }
}
