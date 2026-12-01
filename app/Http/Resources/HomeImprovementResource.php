<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\HomeImprovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read HomeImprovement $resource
 */
final class HomeImprovementResource extends JsonResource
{
    /**
     * @return array{id: int|null, name: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId(),
            'name' => $this->resource->getName(),
        ];
    }
}
