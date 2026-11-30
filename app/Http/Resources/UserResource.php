<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\User;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public view of a user. Never includes the password hash.
 *
 * @property-read User $resource
 */
final class UserResource extends JsonResource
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
            'type' => $this->resource->getType()->value,
            'createdAt' => $this->formatDate($this->resource->getCreatedAt()),
            'updatedAt' => $this->formatDate($this->resource->getUpdatedAt()),
        ];
    }
}
