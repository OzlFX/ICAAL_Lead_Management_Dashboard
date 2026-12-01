<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPortalAccess;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Replace a user's portal access and roles.
 */
final class UpdateUserAccessRequest extends FormRequest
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
        return $this->accessRules();
    }
}
