<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPortalAccess;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add a user: email + portal access. Uniqueness is checked by UserService
 * (through the mapper), not by a "unique:" rule.
 */
final class StoreUserRequest extends FormRequest
{
    use ValidatesPortalAccess;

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
            ...$this->accessRules(),
        ];
    }
}
