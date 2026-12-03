<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\RoleType;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

/**
 * Add A User popup on a business (Installers page): { user_id, role }, a
 * user from the popup's list (meta.available). BusinessMemberService checks
 * the role may be given and the account is available.
 */
final class AddBusinessMemberRequest extends FormRequest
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
            'user_id' => ['required', 'string', 'uuid'],
            'role' => ['required', 'string', 'in:' . implode(',', RoleType::slugs())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['user_id.required' => 'Choose a user.', 'role.required' => 'Choose a role.'];
    }

    public function userId(): string
    {
        return strtolower($this->string('user_id')->toString());
    }

    public function role(): RoleType
    {
        return RoleType::fromSlug($this->string('role')->toString()) ?? throw new LogicException('Validated.');
    }
}
