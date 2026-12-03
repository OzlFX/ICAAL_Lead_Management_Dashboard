<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Business settings: the lead email address. Leave it empty to use the
 * primary contact email.
 */
final class UpdateBusinessSettingsRequest extends FormRequest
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
            'leadEmail' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['leadEmail' => 'email address'];
    }

    public function leadEmail(): ?string
    {
        $email = $this->validated('leadEmail');

        return is_string($email) ? $email : null;
    }
}
