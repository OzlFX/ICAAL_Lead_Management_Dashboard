<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\UserDetails;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

/**
 * Add user / Edit user: email, one portal, a role and (for Installer users)
 * a business.
 *
 * Shape only. Whether THIS manager may give that portal, role or business,
 * whether the business exists and whether the email is free are checked by
 * UserService on the server.
 */
final class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'portal' => ['required', 'string', 'in:' . implode(',', PortalType::slugs())],
            'role' => ['required', 'string', 'in:' . implode(',', RoleType::slugs())],
            'business_id' => ['nullable', 'string', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'portal.required' => 'Choose a portal.',
            'role.required' => 'Choose a role.',
        ];
    }

    public function details(): UserDetails
    {
        $businessId = $this->validated('business_id');

        return new UserDetails(
            email: $this->string('email')->toString(),
            portal: PortalType::fromSlug($this->string('portal')->toString()) ?? throw new LogicException('Validated.'),
            role: RoleType::fromSlug($this->string('role')->toString()) ?? throw new LogicException('Validated.'),
            businessId: is_string($businessId) && $businessId !== '' ? strtolower($businessId) : null,
        );
    }
}
