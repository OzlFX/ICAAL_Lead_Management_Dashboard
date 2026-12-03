<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Entities\LeadNote;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Add note and Edit note popups: the note's text.
 */
final class SaveLeadNoteRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:' . LeadNote::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Write the note.',
            'body.max' => 'Notes can be up to ' . LeadNote::MAX_LENGTH . ' characters.',
        ];
    }

    public function body(): string
    {
        return (string) $this->validated('body');
    }
}
