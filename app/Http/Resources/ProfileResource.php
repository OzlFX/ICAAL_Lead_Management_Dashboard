<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\AuthSession;
use App\Http\Resources\Concerns\LinksAvatars;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in user's own profile: their account, their "profiles" row
 * (name, phone number, portal access, role, business) and picture. Used in
 * the session and returned by the profile API.
 *
 * avatarUrl points at /api/profile/avatar, which only ever returns the
 * signed-in user's own picture; "v" changes with each new picture so the
 * browser doesn't show a cached old one.
 *
 * @property-read AuthSession $resource
 */
final class ProfileResource extends JsonResource
{
    use LinksAvatars;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource->user;
        $profile = $this->resource->profile;
        $avatar = $user->getAvatarPath();
        $portal = $profile?->portalType();
        $role = $profile?->roleType();
        $business = $profile?->getBusiness();

        return [
            ...(new UserResource($user))->toArray($request),
            'name' => $profile?->getName(),
            'phone' => $profile?->getPhoneNumber(),
            'portalAccess' => $portal === null ? null : ['type' => $portal->slug(), 'label' => $portal->label()],
            'role' => $role === null ? null : ['slug' => $role->slug(), 'label' => $role->label()],
            'business' => $business === null ? null : ['id' => $business->getId(), 'name' => $business->getName()],
            'avatarUrl' => $this->avatarUrl('/api/profile/avatar', $avatar),
        ];
    }
}
