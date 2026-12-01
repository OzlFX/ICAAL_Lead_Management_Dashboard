<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Business $resource
 */
final class BusinessResource extends JsonResource
{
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
        ];
    }
}
