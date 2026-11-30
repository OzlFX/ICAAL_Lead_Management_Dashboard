<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in user plus the portal they may access. Returned by login and
 * by the "current session" endpoint, so the frontend reads one shape.
 *
 * @property-read User $resource
 */
final class AuthSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = $this->resource->getType();

        return [
            'user' => new UserResource($this->resource),
            'portal' => [
                'type' => $type->value,
                'label' => $type->label(),
                'homePath' => $type->homePath(),
            ],
        ];
    }
}
