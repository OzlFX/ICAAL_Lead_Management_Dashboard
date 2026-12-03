<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The Assign popup: the business to give the lead to, or null to take the
 * allocation away. Whether the business exists is checked by EnquiryService.
 */
final class AllocateLeadRequest extends FormRequest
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
            'business_id' => ['present', 'nullable', 'string', 'uuid'],
        ];
    }

    public function businessId(): ?string
    {
        $id = $this->validated('business_id');

        return is_string($id) && $id !== '' ? strtolower($id) : null;
    }
}
