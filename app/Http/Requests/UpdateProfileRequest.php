<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ProfileDetails;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The profile popup: name and phone, both optional. The email can't be
 * changed here; any "email" sent is ignored.
 */
final class UpdateProfileRequest extends FormRequest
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
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\-\s]{7,}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid phone number.'];
    }

    public function details(): ProfileDetails
    {
        $name = $this->validated('name');
        $phone = $this->validated('phone');

        return new ProfileDetails(
            name: is_string($name) ? $name : null,
            phone: is_string($phone) ? $phone : null,
        );
    }
}
